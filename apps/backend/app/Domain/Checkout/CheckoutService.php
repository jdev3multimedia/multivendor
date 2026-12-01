<?php

namespace App\Domain\Checkout;

use App\Domain\Inventory\InventoryService;
use App\Domain\Stores\Models\Branch;
use App\Domain\Promotions\Models\Coupon;
use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderItem;
use App\Domain\Orders\Models\OrderSuborder;
use App\Domain\Payments\Models\Payment;
use App\Domain\Products\Models\Product;
use App\Domain\Inventory\Models\StockReservation;
use App\Domain\Tenants\Models\Tenant;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CheckoutService
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function place(Tenant $tenant, array $input): Order
    {
        $this->inventory->releaseExpired();
        $existing = Order::query()->where('idempotency_key', $input['idempotency_key'])->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($tenant, $input) {
            $product = Product::query()->where('tenant_id', $tenant->id)->where('status', 'published')->find($input['product_id']);
            $branch = Branch::query()->where('tenant_id', $tenant->id)->find($input['branch_id']);
            if ($product === null || $branch === null || $branch->vendor_id !== $product->vendor_id) {
                throw new RuntimeException('That product is not available.');
            }

            $qty = (int) $input['qty'];
            $merchandise = $product->price_minor * $qty;
            $discount = $this->discount($tenant->id, $input['coupon_code'] ?? null, $merchandise);
            $total = $merchandise - $discount['amount'];

            $order = Order::query()->create([
                'tenant_id' => $tenant->id,
                'number' => 'PENDING',
                'status' => 'pending_payment',
                'currency_code' => $product->currency_code,
                'merchandise_minor' => $merchandise,
                'discount_minor' => $discount['amount'],
                'discount_funding' => $discount['funding'],
                'total_minor' => $total,
                'customer_name' => $input['customer_name'],
                'customer_email' => $input['customer_email'],
                'idempotency_key' => $input['idempotency_key'],
            ]);
            $order->update(['number' => 'ORD-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)]);

            $suborder = OrderSuborder::query()->create([
                'order_id' => $order->id,
                'tenant_id' => $tenant->id,
                'vendor_id' => $product->vendor_id,
                'branch_id' => $branch->id,
                'status' => 'pending_vendor',
                'total_minor' => $total,
            ]);
            $item = OrderItem::query()->create([
                'order_suborder_id' => $suborder->id,
                'product_id' => $product->id,
                'sku' => $product->sku,
                'qty' => $qty,
                'unit_price_minor' => $product->price_minor,
                'line_total_minor' => $merchandise,
            ]);

            if ($this->inventory->tracksStock($product)) {
                $stock = InventoryItem::query()->where('branch_id', $branch->id)->where('product_id', $product->id)->first();
                if ($stock === null) {
                    throw new RuntimeException('Not enough stock.');
                }
                $this->inventory->reserve($stock, $item, $qty);
            }

            Payment::query()->create([
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'method' => 'cod',
                'status' => 'pending',
                'amount_minor' => $total,
                'currency_code' => $product->currency_code,
            ]);

            return $order->fresh();
        });
    }

    public function capture(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'captured') {
                return;
            }

            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $reservations = StockReservation::query()
                ->where('tenant_id', $order->tenant_id)
                ->whereIn('order_item_id', OrderItem::query()->whereIn('order_suborder_id', $order->suborders()->pluck('id'))->pluck('id'))
                ->where('status', 'pending')
                ->get();

            foreach ($reservations as $reservation) {
                if ($reservation->expires_at->isPast()) {
                    throw new RuntimeException('Reservation expired.');
                }
                $this->inventory->commit($reservation);
            }

            $commissionable = $order->discount_funding === 'platform'
                ? $order->merchandise_minor
                : $order->merchandise_minor - $order->discount_minor;
            $commission = intdiv($commissionable * 10, 100);
            $vendorPayable = $commissionable - $commission;
            $this->entry($payment, 'platform_cash', 'debit', $order->total_minor);
            if ($order->discount_funding === 'platform' && $order->discount_minor > 0) {
                $this->entry($payment, 'platform_discount', 'debit', $order->discount_minor);
            }
            $this->entry($payment, 'vendor_payable', 'credit', $vendorPayable);
            $this->entry($payment, 'platform_commission', 'credit', $commission);

            $payment->update(['status' => 'captured']);
            $order->update(['status' => 'paid']);
            $order->suborders()->update(['status' => 'confirmed']);
        });
    }

    public function cancel(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($order->status !== 'pending_payment') {
                throw new RuntimeException('Only unpaid orders can be cancelled here.');
            }
            StockReservation::query()->where('status', 'pending')->whereIn(
                'order_item_id',
                OrderItem::query()->whereIn('order_suborder_id', $order->suborders()->pluck('id'))->pluck('id'),
            )->each(fn (StockReservation $reservation) => $this->inventory->release($reservation));
            $order->update(['status' => 'cancelled']);
            $order->suborders()->update(['status' => 'cancelled']);
            $order->payment()->update(['status' => 'cancelled']);
        });
    }

    private function discount(int $tenantId, ?string $code, int $merchandise): array
    {
        if ($code === null || $code === '') {
            return ['amount' => 0, 'funding' => null];
        }
        $coupon = Coupon::query()->where('tenant_id', $tenantId)->where('code', $code)->where('active', true)->first();
        if ($coupon === null || $coupon->type !== 'percent') {
            throw new RuntimeException('Coupon is not valid.');
        }
        $amount = intdiv($merchandise * $coupon->value, 100);

        return ['amount' => min($amount, $merchandise), 'funding' => $coupon->funding];
    }

    private function entry(Payment $payment, string $account, string $direction, int $amount): void
    {
        if ($amount === 0) {
            return;
        }
        LedgerEntry::query()->create([
            'tenant_id' => $payment->tenant_id,
            'payment_id' => $payment->id,
            'account' => $account,
            'direction' => $direction,
            'amount_minor' => $amount,
            'currency_code' => $payment->currency_code,
        ]);
    }
}

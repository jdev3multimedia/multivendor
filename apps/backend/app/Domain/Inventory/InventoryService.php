<?php

namespace App\Domain\Inventory;

use App\Domain\Inventory\Models\InventoryItem;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Orders\Models\OrderItem;
use App\Domain\Products\Models\Product;
use App\Domain\Inventory\Models\StockReservation;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService
{
    public function receive(int $tenantId, int $branchId, int $productId, int $qty, string $reason = 'receipt'): InventoryItem
    {
        return DB::transaction(function () use ($tenantId, $branchId, $productId, $qty, $reason) {
            $item = InventoryItem::query()->firstOrCreate(
                ['branch_id' => $branchId, 'product_id' => $productId],
                ['tenant_id' => $tenantId, 'on_hand' => 0, 'reserved' => 0, 'safety_stock' => 0],
            );
            if ($item->tenant_id !== $tenantId) {
                throw new RuntimeException('Stock is outside this marketplace.');
            }
            $item->increment('on_hand', $qty);
            InventoryMovement::query()->create([
                'tenant_id' => $tenantId,
                'inventory_item_id' => $item->id,
                'type' => 'receipt',
                'qty' => $qty,
                'reason' => $reason,
            ]);

            return $item->fresh();
        });
    }

    public function available(InventoryItem $item): int
    {
        return $item->on_hand - $item->reserved - $item->safety_stock;
    }

    public function reserve(InventoryItem $item, OrderItem $orderItem, int $qty): StockReservation
    {
        $updated = InventoryItem::query()
            ->whereKey($item->id)
            ->whereRaw('(on_hand - reserved - safety_stock) >= ?', [$qty])
            ->increment('reserved', $qty);

        if ($updated !== 1) {
            throw new RuntimeException('Not enough stock.');
        }

        return StockReservation::query()->create([
            'tenant_id' => $item->tenant_id,
            'inventory_item_id' => $item->id,
            'order_item_id' => $orderItem->id,
            'qty' => $qty,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);
    }

    public function commit(StockReservation $reservation): void
    {
        if ($reservation->status !== 'pending') {
            return;
        }

        $item = InventoryItem::query()->lockForUpdate()->findOrFail($reservation->inventory_item_id);
        $item->decrement('reserved', $reservation->qty);
        $item->decrement('on_hand', $reservation->qty);
        $reservation->update(['status' => 'committed']);
        InventoryMovement::query()->create([
            'tenant_id' => $reservation->tenant_id,
            'inventory_item_id' => $item->id,
            'type' => 'sale',
            'qty' => -1 * $reservation->qty,
            'reason' => 'payment',
        ]);
    }

    public function release(StockReservation $reservation): void
    {
        if ($reservation->status !== 'pending') {
            return;
        }

        InventoryItem::query()->whereKey($reservation->inventory_item_id)->decrement('reserved', $reservation->qty);
        $reservation->update(['status' => 'released']);
    }

    public function releaseExpired(): void
    {
        StockReservation::query()
            ->where('status', 'pending')
            ->where('expires_at', '<', now())
            ->orderBy('id')
            ->each(function (StockReservation $reservation): void {
                DB::transaction(fn () => $this->release($reservation->fresh()));
            });
    }

    public function tracksStock(Product $product): bool
    {
        return ! in_array($product->type, ['digital', 'service'], true);
    }
}

<?php

namespace App\Domain\Orders;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderSuborder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FulfilmentService
{
    public const NEXT = [
        'confirmed' => 'processing',
        'processing' => 'ready_for_dispatch',
        'ready_for_dispatch' => 'assigned',
        'assigned' => 'picked_up',
        'picked_up' => 'out_for_delivery',
        'out_for_delivery' => 'delivered',
        'delivered' => 'completed',
    ];

    public static function next(string $status): ?string
    {
        return self::NEXT[$status] ?? null;
    }

    public function advance(OrderSuborder $suborder): OrderSuborder
    {
        return DB::transaction(function () use ($suborder) {
            $suborder = OrderSuborder::query()->lockForUpdate()->findOrFail($suborder->id);
            $next = self::next($suborder->status);
            if ($next === null) {
                throw new RuntimeException('This suborder cannot move forward from '.$suborder->status.'.');
            }

            $order = Order::query()->lockForUpdate()->findOrFail($suborder->order_id);
            if (! in_array($order->status, ['paid', 'partially_fulfilled', 'fulfilled'], true)) {
                throw new RuntimeException('Payment must be captured before fulfilment.');
            }

            $suborder->update(['status' => $next]);
            $this->rollup($order);

            return $suborder->fresh();
        });
    }

    private function rollup(Order $order): void
    {
        $statuses = $order->suborders()->pluck('status');
        if ($statuses->every(fn (string $status) => $status === 'completed')) {
            $order->update(['status' => 'completed']);

            return;
        }
        if ($statuses->every(fn (string $status) => in_array($status, ['delivered', 'completed'], true))) {
            $order->update(['status' => 'fulfilled']);
        }
    }
}

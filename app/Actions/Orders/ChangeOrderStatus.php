<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\InvalidStatusTransitionException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeOrderStatus
{
    /**
     * The single source of truth for manual status changes: from => allowed targets.
     * Nothing may transition to Paid; that only happens through PayOrder.
     *
     * @var array<string, array<int, OrderStatus>>
     */
    private const TRANSITIONS = [
        'pending' => [OrderStatus::Cancelled],
        'paid' => [OrderStatus::Completed, OrderStatus::Cancelled],
    ];

    /**
     * @return array<int, OrderStatus>
     */
    public static function allowedFrom(OrderStatus $from): array
    {
        return self::TRANSITIONS[$from->value] ?? [];
    }

    /**
     * @param  User|null  $actor  When a non-admin user acts, they may only cancel a still-pending
     *                            order (checked under the lock; paid -> cancelled is admin-only).
     */
    public function handle(Order $order, OrderStatus $to, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $to, $actor) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! in_array($to, self::allowedFrom($from), true)) {
                throw new InvalidStatusTransitionException($from, $to);
            }

            if ($actor !== null && ! $actor->isAdmin() && $from !== OrderStatus::Pending) {
                throw new InvalidStatusTransitionException($from, $to);
            }

            if ($from === OrderStatus::Paid && $to === OrderStatus::Cancelled) {
                $this->restoreStock($locked);
                $locked->payment()->update(['status' => PaymentStatus::Voided]);
                $locked->payment_status = PaymentStatus::Voided;
            }

            $locked->status = $to;
            $locked->save();

            return $locked;
        });
    }

    private function restoreStock(Order $order): void
    {
        $items = $order->items()->whereNotNull('product_id')->get();

        $products = Product::withTrashed()
            ->whereIn('id', $items->pluck('product_id')->unique()->sort()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $products->get($item->product_id)?->increment('stock', $item->quantity);
        }
    }
}

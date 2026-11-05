<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\InsufficientStockException;
use App\Exceptions\Domain\OrderNotPayableException;
use App\Models\Order;
use App\Models\Product;
use App\Payments\PaymentGateway;
use App\Services\Cart;
use Illuminate\Support\Facades\DB;

class PayOrder
{
    public function __construct(private PaymentGateway $gateway, private Cart $cart) {}

    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            // 1. Lock the order and judge it on the locked row, never the caller's copy.
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Pending) {
                throw new OrderNotPayableException;
            }

            $items = $locked->items()->get();

            // 2. Lock products (including soft-deleted) in id order to avoid deadlocks.
            $products = Product::withTrashed()
                ->whereIn('id', $items->pluck('product_id')->filter()->unique()->sort()->values())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $purchasable = Product::visible()->whereIn('id', $products->keys())->pluck('id')->flip();

            $short = $items->filter(function ($item) use ($products, $purchasable) {
                $product = $products->get($item->product_id);

                return ! $product
                    || ! $purchasable->has($product->id)
                    || $item->quantity > $product->stock;
            });

            // A force-deleted product leaves a null product_id: still a refusal, just without an id to report.
            if ($short->isNotEmpty()) {
                throw new InsufficientStockException(
                    $short->pluck('product_id')->filter()->unique()->values()->all()
                );
            }

            // 3. Charge.
            $result = $this->gateway->charge($locked);

            if (! $result->success) {
                throw new OrderNotPayableException;
            }

            // 4. Record the payment.
            $locked->payment()->create([
                'method' => 'test',
                'amount' => $locked->total,
                'status' => PaymentStatus::Paid,
                'reference' => $result->reference,
            ]);

            // 5. Decrement stock on the locked rows.
            foreach ($items as $item) {
                $products[$item->product_id]->decrement('stock', $item->quantity);
            }

            // 6. Mark the order paid.
            $locked->update([
                'status' => OrderStatus::Paid,
                'payment_status' => PaymentStatus::Paid,
                'paid_at' => now(),
            ]);

            // 7. Empty the cart.
            $this->cart->clearFor($locked->customer_id);

            return $locked;
        });
    }
}

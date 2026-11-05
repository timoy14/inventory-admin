<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\CartEmptyException;
use App\Exceptions\Domain\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use Illuminate\Support\Facades\DB;

class PlaceOrder
{
    public function __construct(private Cart $cart) {}

    /**
     * Turn the customer's cart into a pending, unpaid order. Stock is not
     * touched here (that happens on payment) and the cart is left intact.
     */
    public function handle(User $customer): Order
    {
        return DB::transaction(function () use ($customer) {
            $lines = $this->cart->items($customer);

            if ($lines->isEmpty()) {
                throw new CartEmptyException;
            }

            // Re-read through visible(): a deactivated product or suspended seller
            // since the item was carted counts as unavailable.
            $products = Product::visible()
                ->whereIn('id', $lines->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $offending = $lines
                ->filter(fn ($line) => ! $products->has($line->product_id)
                    || $line->quantity > $products[$line->product_id]->stock)
                ->pluck('product_id')
                ->all();

            if ($offending !== []) {
                throw new InsufficientStockException($offending);
            }

            $total = '0.00';
            $rows = [];

            foreach ($lines as $line) {
                $product = $products[$line->product_id];
                $lineTotal = bcmul((string) $product->price, (string) $line->quantity, 2);
                $total = bcadd($total, $lineTotal, 2);

                $rows[] = [
                    'product_id' => $product->id,
                    'seller_id' => $product->seller_id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $line->quantity,
                    'line_total' => $lineTotal,
                ];
            }

            $order = Order::create([
                'customer_id' => $customer->id,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'subtotal' => $total,
                'total' => $total,
            ]);

            $order->items()->createMany($rows);

            return $order->load('items');
        });
    }
}

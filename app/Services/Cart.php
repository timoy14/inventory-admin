<?php

namespace App\Services;

use App\Exceptions\Domain\InsufficientStockException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class Cart
{
    /**
     * @return Collection<int, CartItem>
     */
    public function items(User $user): Collection
    {
        // Soft-deleted products stay loaded so a carted line never breaks the cart view.
        return CartItem::with(['product' => fn ($q) => $q->withTrashed()->with(['category', 'seller'])])
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();
    }

    public function add(User $user, Product $product, int $quantity): CartItem
    {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($user, $product, $quantity) {
            $item = CartItem::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            return $this->persist($user, $product, ($item->quantity ?? 0) + $quantity, $item);
        });
    }

    public function update(User $user, Product $product, int $quantity): CartItem
    {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($user, $product, $quantity) {
            $item = CartItem::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            return $this->persist($user, $product, $quantity, $item);
        });
    }

    public function remove(User $user, Product $product): void
    {
        CartItem::where('user_id', $user->id)->where('product_id', $product->id)->delete();
    }

    public function clear(User $user): void
    {
        $this->clearFor($user->id);
    }

    public function clearFor(int $userId): void
    {
        CartItem::where('user_id', $userId)->delete();
    }

    /**
     * Cart total as a 2dp string, computed with bcmath (no float accumulation).
     */
    public function subtotal(User $user): string
    {
        return $this->subtotalOf($this->items($user));
    }

    /**
     * Same as subtotal(), for items that are already loaded (with their product).
     *
     * @param  iterable<int, CartItem>  $items
     */
    public function subtotalOf(iterable $items): string
    {
        $total = '0.00';

        foreach ($items as $item) {
            $line = bcmul((string) $item->product->price, (string) $item->quantity, 2);
            $total = bcadd($total, $line, 2);
        }

        return $total;
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least 1.');
        }
    }

    private function persist(User $user, Product $product, int $quantity, ?CartItem $item): CartItem
    {
        $purchasable = Product::visible()->whereKey($product->id)->first();

        if (! $purchasable || $quantity > $purchasable->stock) {
            throw new InsufficientStockException([$product->id]);
        }

        if ($item) {
            $item->update(['quantity' => $quantity]);

            return $item;
        }

        return CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
        ]);
    }
}

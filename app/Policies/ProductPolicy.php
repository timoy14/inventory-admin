<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function update(User $user, Product $product): bool
    {
        return $this->manages($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->manages($user, $product);
    }

    private function manages(User $user, Product $product): bool
    {
        return $user->isAdmin()
            || ($user->isSeller() && $product->seller_id === $user->id);
    }
}

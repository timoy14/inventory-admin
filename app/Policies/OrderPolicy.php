<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $order->customer_id === $user->id;
    }

    /** Only the owning customer pays for an order. */
    public function pay(User $user, Order $order): bool
    {
        return $order->customer_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->isAdmin()
            || ($order->customer_id === $user->id && $order->status === OrderStatus::Pending);
    }
}

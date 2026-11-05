<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 5, 500);

        return [
            'customer_id' => User::factory()->customer(),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal' => $amount,
            'total' => $amount,
            'paid_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'paid_at' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state([
            'status' => OrderStatus::Paid,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state([
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Unpaid,
            'paid_at' => null,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'method' => 'test',
            'amount' => fake()->randomFloat(2, 5, 500),
            'status' => PaymentStatus::Paid,
            'reference' => 'TEST-'.Str::upper(Str::random(10)),
        ];
    }
}

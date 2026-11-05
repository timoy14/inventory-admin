<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Support\Str;

/**
 * Test-mode gateway: never takes real money and always succeeds.
 */
class TestPaymentGateway implements PaymentGateway
{
    public function charge(Order $order): PaymentResult
    {
        return new PaymentResult(true, 'TEST-'.Str::upper(Str::random(12)));
    }
}

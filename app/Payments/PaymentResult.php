<?php

namespace App\Payments;

final class PaymentResult
{
    public function __construct(public bool $success, public string $reference) {}
}

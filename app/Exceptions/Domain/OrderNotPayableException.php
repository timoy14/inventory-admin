<?php

namespace App\Exceptions\Domain;

class OrderNotPayableException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This order cannot be paid. It may already be paid or cancelled.');
    }

    public function errorCode(): string
    {
        return 'order_not_payable';
    }
}

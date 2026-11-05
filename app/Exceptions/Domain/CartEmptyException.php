<?php

namespace App\Exceptions\Domain;

class CartEmptyException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Your cart is empty.');
    }

    public function errorCode(): string
    {
        return 'cart_empty';
    }
}

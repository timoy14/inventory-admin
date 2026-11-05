<?php

namespace App\Exceptions\Domain;

use App\Enums\OrderStatus;

class InvalidStatusTransitionException extends DomainException
{
    public function __construct(public readonly OrderStatus $from, public readonly OrderStatus $to)
    {
        parent::__construct("An order cannot move from {$from->value} to {$to->value}.");
    }

    public function errorCode(): string
    {
        return 'invalid_status_transition';
    }

    public function context(): array
    {
        return ['from' => $this->from->value, 'to' => $this->to->value];
    }
}

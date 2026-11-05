<?php

namespace App\Exceptions\Domain;

use RuntimeException;

abstract class DomainException extends RuntimeException
{
    /**
     * Stable machine-readable code for API clients.
     */
    abstract public function errorCode(): string;

    /**
     * Extra data merged into the API error payload.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [];
    }
}

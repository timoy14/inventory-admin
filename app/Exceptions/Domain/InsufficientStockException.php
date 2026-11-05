<?php

namespace App\Exceptions\Domain;

class InsufficientStockException extends DomainException
{
    /**
     * @param  array<int, int>  $productIds
     */
    public function __construct(public readonly array $productIds)
    {
        parent::__construct('Some items are out of stock or no longer available in the requested quantity.');
    }

    public function errorCode(): string
    {
        return 'insufficient_stock';
    }

    public function context(): array
    {
        return ['product_ids' => array_values($this->productIds)];
    }
}

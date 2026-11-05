<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CartItem */
class CartItemResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $price = (string) $this->product->price;

        return [
            'product_id' => $this->product_id,
            'quantity' => $this->quantity,
            'unit_price' => bcadd($price, '0', 2),
            'line_total' => bcmul($price, (string) $this->quantity, 2),
            'product' => new ProductResource($this->product),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order as one seller sees it: only that seller's items are loaded into `items`.
 *
 * @mixin Order
 */
class SellerOrderResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sellerTotal = $this->items->reduce(
            fn (string $sum, $item) => bcadd($sum, (string) $item->line_total, 2),
            '0.00',
        );

        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => ['name' => $this->customer?->name],
            'items' => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => $item->line_total,
            ])->values(),
            'seller_total' => $sellerTotal,
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'sku' => $this->sku,
            'price' => $this->price,
            'stock' => $this->stock,
            'status' => $this->status->value,
            'images' => array_map(
                fn (string $path) => ['path' => $path, 'url' => Storage::disk('public')->url($path)],
                $this->images ?? [],
            ),
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null,
            'seller' => $this->seller
                ? ['id' => $this->seller->id, 'name' => $this->seller->name, 'shop_name' => $this->seller->shop_name]
                : null,
        ];
    }
}

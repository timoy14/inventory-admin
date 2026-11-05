<?php

namespace App\Http\Requests\Concerns;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

/**
 * Product validation shared by the admin and seller API requests.
 * Excludes seller_id, which each request decides for itself.
 */
trait HasProductRules
{
    public const MAX_IMAGES = 5;

    /**
     * @return array<string, mixed>
     */
    protected function productRules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            // Rule::unique queries the table directly, so soft-deleted rows count (the DB index covers them too).
            'sku' => ['required', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($product?->getKey())],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:2048'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['images', 'remove_images', 'remove_images.*'])) {
                return;
            }

            /** @var Product|null $product */
            $product = $this->route('product');
            $existing = $product->images ?? [];
            $kept = count(array_diff($existing, $this->array('remove_images')));
            $total = $kept + count($this->file('images', []));

            if ($total > self::MAX_IMAGES) {
                $validator->errors()->add('images', 'A product can have at most '.self::MAX_IMAGES.' images.');
            }
        }];
    }
}

<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Concerns\HasProductRules;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class SellerProductRequest extends FormRequest
{
    use HasProductRules;

    /** Ownership is checked before validation so another seller's product is 403, not 422. */
    public function authorize(): bool
    {
        $product = $this->route('product');

        return ! $product instanceof Product || $this->user()->can('update', $product);
    }

    /**
     * seller_id is intentionally absent: the controller forces it to the authenticated seller.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->productRules();
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CartItemResource;
use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private Cart $cart) {}

    public function show(Request $request): JsonResponse
    {
        return $this->cartResponse($request);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id,deleted_at,NULL'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->cart->add($request->user(), Product::findOrFail((int) $data['product_id']), $data['quantity']);

        return $this->cartResponse($request);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);

        $this->cart->update($request->user(), $product, $data['quantity']);

        return $this->cartResponse($request);
    }

    /** The product may be soft-deleted or hidden since it was carted; the line must still be removable. */
    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->cart->remove($request->user(), $product);

        return $this->cartResponse($request);
    }

    private function cartResponse(Request $request): JsonResponse
    {
        $items = $this->cart->items($request->user());

        return response()->json([
            'items' => CartItemResource::collection($items)->resolve($request),
            'subtotal' => $this->cart->subtotalOf($items),
        ]);
    }
}

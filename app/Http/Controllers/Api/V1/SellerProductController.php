<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Products\SaveProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SellerProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SellerProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = Product::query()
            ->where('seller_id', $request->user()->id)
            ->with(['category:id,name', 'seller:id,name,shop_name'])
            ->orderByDesc('id')
            ->paginate(20);

        return ProductResource::collection($products);
    }

    public function store(SellerProductRequest $request, SaveProduct $save): JsonResponse
    {
        // seller_id is never read from input.
        $product = $save->handle([...$request->validated(), 'seller_id' => $request->user()->id]);

        return (new ProductResource($this->loaded($product)))->response()->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        Gate::authorize('update', $product);

        return new ProductResource($this->loaded($product));
    }

    public function update(SellerProductRequest $request, Product $product, SaveProduct $save): ProductResource
    {
        $product = $save->handle([...$request->validated(), 'seller_id' => $request->user()->id], $product);

        return new ProductResource($this->loaded($product));
    }

    public function destroy(Product $product): Response
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return response()->noContent();
    }

    private function loaded(Product $product): Product
    {
        return $product->load(['category:id,name', 'seller:id,name,shop_name']);
    }
}

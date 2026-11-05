<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Support\Like;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->integer('category_id') ?: null;

        $products = Product::query()
            ->visible()
            ->with(['category:id,name', 'seller:id,name,shop_name'])
            ->when($search !== '', fn ($q) => Like::search($q, $search, ['name', 'sku']))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(int $id): ProductResource
    {
        $product = Product::query()
            ->visible()
            ->with(['category:id,name', 'seller:id,name,shop_name'])
            ->findOrFail($id);

        return new ProductResource($product);
    }

    public function categories(): AnonymousResourceCollection
    {
        return CategoryResource::collection(Category::query()->orderBy('name')->get());
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Products\SaveProduct;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\Settings;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    private const SORTS = ['name', 'price', 'stock', 'created_at'];

    public function index(Request $request, Settings $settings): Response
    {
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $stock = in_array($request->query('stock'), ['low', 'out'], true) ? $request->query('stock') : null;
        $status = ProductStatus::tryFrom((string) $request->query('status'))?->value;
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->integer('category_id') ?: null;
        $sellerId = $request->integer('seller_id') ?: null;

        $products = Product::query()
            ->with(['category:id,name', 'seller:id,name'])
            ->when($search !== '', fn ($q) => Like::search($q, $search, ['name', 'sku']))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($sellerId, fn ($q) => $q->where('seller_id', $sellerId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($stock === 'low', fn ($q) => $q->lowStock($settings->get('low_stock_threshold')))
            ->when($stock === 'out', fn ($q) => $q->outOfStock())
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => $p->price,
                'stock' => $p->stock,
                'status' => $p->status->value,
                'category' => $p->category?->name,
                'seller' => $p->seller?->name,
                'image_url' => $p->imageUrls()[0] ?? null,
            ]);

        return Inertia::render('admin/products/Index', [
            'products' => $products,
            'filters' => [
                'search' => $search === '' ? null : $search,
                'category_id' => $categoryId,
                'seller_id' => $sellerId,
                'status' => $status,
                'stock' => $stock,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'categories' => $this->categories(),
            'sellers' => $this->sellers(),
            'low_stock_threshold' => $settings->get('low_stock_threshold'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/products/Form', [
            'product' => null,
            'categories' => $this->categories(),
            'sellers' => $this->sellers(),
        ]);
    }

    public function store(ProductRequest $request, SaveProduct $save): RedirectResponse
    {
        $save->handle($request->validated());

        return to_route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product): Response
    {
        $urls = $product->imageUrls();

        return Inertia::render('admin/products/Form', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'category_id' => $product->category_id,
                'seller_id' => $product->seller_id,
                'sku' => $product->sku,
                'price' => $product->price,
                'stock' => $product->stock,
                'status' => $product->status->value,
                'images' => collect($product->images ?? [])
                    ->values()
                    ->map(fn (string $path, int $i) => ['path' => $path, 'url' => $urls[$i]])
                    ->all(),
            ],
            'categories' => $this->categories(),
            'sellers' => $this->sellers(),
        ]);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): RedirectResponse
    {
        $save->handle($request->validated(), $product);

        return to_route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return to_route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function stock(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate(['stock' => ['required', 'integer', 'min:0']]);

        $product->update(['stock' => $data['stock']]);

        return back()->with('success', 'Stock updated.');
    }

    /**
     * @return Collection<int, Category>
     */
    private function categories()
    {
        return Category::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, User>
     */
    private function sellers()
    {
        return User::query()->sellers()->orderBy('name')->get(['id', 'name']);
    }
}

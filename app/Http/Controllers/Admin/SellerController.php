<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesUsers;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Like;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SellerController extends Controller
{
    use ManagesUsers;

    public function index(Request $request): Response
    {
        [$search, $status] = $this->searchAndStatus($request);

        $sellers = User::query()
            ->sellers()
            ->withCount('products')
            ->addSelect(['revenue' => $this->revenueItems()->whereColumn('seller_id', 'users.id')->selectRaw('COALESCE(SUM(line_total), 0)')])
            ->when($search !== '', fn ($q) => Like::search($q, $search, ['name', 'email', 'shop_name']))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'shop_name' => $u->shop_name,
                'status' => $u->status->value,
                'created_at' => $u->created_at?->toIso8601String(),
                'products_count' => $u->products_count,
                'revenue' => Money::decimal($u->getAttribute('revenue')),
            ]);

        return Inertia::render('admin/sellers/Index', [
            'sellers' => $sellers,
            'filters' => $this->filtersProp($search, $status),
        ]);
    }

    public function show(User $seller): Response
    {
        $totals = $this->revenueItems()
            ->where('seller_id', $seller->getKey())
            ->selectRaw('COALESCE(SUM(line_total), 0) as revenue, COALESCE(SUM(quantity), 0) as units_sold')
            ->first();

        $products = $seller->products()
            ->with('category:id,name')
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => $p->price,
                'stock' => $p->stock,
                'status' => $p->status->value,
                'category' => $p->category?->name,
            ]);

        return Inertia::render('admin/sellers/Show', [
            'user' => $this->userData($seller),
            'products' => $products,
            'revenue' => Money::decimal($totals->getAttribute('revenue')),
            'units_sold' => (int) $totals->getAttribute('units_sold'),
        ]);
    }

    protected function resource(): string
    {
        return 'sellers';
    }

    protected function roleLabel(): string
    {
        return 'Seller';
    }

    /**
     * @return array<string, mixed>
     */
    protected function extraUserData(User $user): array
    {
        return ['shop_name' => $user->shop_name];
    }

    /**
     * Order items from revenue (paid or completed) orders; callers narrow to a seller.
     *
     * @return Builder<OrderItem>
     */
    private function revenueItems(): Builder
    {
        return OrderItem::query()->whereIn('order_id', Order::query()->revenue()->select('orders.id'));
    }
}

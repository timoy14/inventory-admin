<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class DashboardMetrics
{
    private const CHART_DAYS = 30;

    /**
     * Revenue is dated by paid_at when set, otherwise created_at.
     */
    private const REVENUE_DATE = 'COALESCE(paid_at, created_at)';

    public function __construct(private Settings $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $tz = config('app.timezone');
        $now = CarbonImmutable::now($tz);
        $threshold = (int) $this->settings->get('low_stock_threshold');

        $ordersCount = Order::revenue()->count();
        $revenueTotal = $this->revenueSum(Order::revenue());

        return [
            'revenue_today' => $this->revenueSum($this->revenueSince($now->startOfDay())),
            'revenue_month' => $this->revenueSum($this->revenueSince($now->startOfMonth())),
            'revenue_total' => $revenueTotal,
            'orders_count' => $ordersCount,
            'average_order_value' => $ordersCount > 0
                ? Money::decimal((float) $revenueTotal / $ordersCount)
                : '0.00',
            'revenue_chart' => $this->revenueChart($now),
            'top_products' => $this->topProducts(),
            'top_sellers' => $this->topSellers(),
            'low_stock' => Product::where('stock', '<=', $threshold)->orderBy('stock')->orderBy('name')->limit(10)
                ->get(['id', 'name', 'stock'])
                ->map(fn (Product $p) => ['id' => $p->id, 'name' => $p->name, 'stock' => $p->stock])
                ->all(),
            'out_of_stock_count' => Product::outOfStock()->count(),
            'low_stock_count' => Product::lowStock($threshold)->count(),
            'new_customers_month' => User::customers()->where('created_at', '>=', $now->startOfMonth())->count(),
            'new_sellers_month' => User::sellers()->where('created_at', '>=', $now->startOfMonth())->count(),
            'latest_orders' => $this->latestOrders(),
        ];
    }

    /**
     * @return Builder<Order>
     */
    private function revenueSince(CarbonImmutable $from): Builder
    {
        return Order::revenue()->whereRaw(self::REVENUE_DATE.' >= ?', [$from->toDateTimeString()]);
    }

    /**
     * @param  Builder<Order>  $query
     */
    private function revenueSum(Builder $query): string
    {
        return Money::decimal($query->sum('total'));
    }

    /**
     * @return array<int, array{date: string, total: float}>
     */
    private function revenueChart(CarbonImmutable $now): array
    {
        $start = $now->subDays(self::CHART_DAYS - 1)->startOfDay();

        $byDay = $this->revenueSince($start)
            ->selectRaw(self::REVENUE_DATE.' as revenue_at, total')
            ->get()
            ->groupBy(fn ($o) => CarbonImmutable::parse($o->getAttribute('revenue_at'), config('app.timezone'))->format('Y-m-d'))
            ->map(fn ($orders) => (float) $orders->sum('total'));

        return collect(range(0, self::CHART_DAYS - 1))
            ->map(function (int $i) use ($start, $byDay) {
                $date = $start->addDays($i)->format('Y-m-d');

                return ['date' => $date, 'total' => round($byDay->get($date, 0.0), 2)];
            })
            ->all();
    }

    /**
     * @return Builder<OrderItem>
     */
    private function revenueItems(): Builder
    {
        return OrderItem::query()->whereIn('order_id', Order::revenue()->select('id'));
    }

    /**
     * @return array<int, array{product_id: int, name: string, quantity: int, revenue: string}>
     */
    private function topProducts(): array
    {
        return $this->revenueItems()
            ->whereNotNull('product_id')
            ->selectRaw('product_id, MAX(product_name) as name, SUM(quantity) as quantity, SUM(line_total) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'product_id' => (int) $r->product_id,
                'name' => (string) $r->getAttribute('name'),
                'quantity' => (int) $r->quantity,
                'revenue' => Money::decimal($r->getAttribute('revenue')),
            ])
            ->all();
    }

    /**
     * @return array<int, array{seller_id: int, name: string, revenue: string}>
     */
    private function topSellers(): array
    {
        $rows = $this->revenueItems()
            ->whereNotNull('seller_id')
            ->selectRaw('seller_id, SUM(line_total) as revenue')
            ->groupBy('seller_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $sellers = User::whereIn('id', $rows->pluck('seller_id'))->get(['id', 'name', 'shop_name'])->keyBy('id');

        return $rows->map(fn ($r) => [
            'seller_id' => (int) $r->seller_id,
            'name' => $sellers[$r->seller_id]->shop_name ?: $sellers[$r->seller_id]->name,
            'revenue' => Money::decimal($r->getAttribute('revenue')),
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latestOrders(): array
    {
        return Order::with('customer:id,name')
            ->latest()->latest('id')->limit(10)->get()
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'number' => $o->number,
                'customer_name' => $o->customer?->name,
                'total' => Money::decimal($o->total),
                'status' => $o->status->value,
                'created_at' => $o->created_at?->toIso8601String(),
            ])
            ->all();
    }
}

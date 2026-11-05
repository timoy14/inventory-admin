<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function metrics(): array
{
    return app(DashboardMetrics::class)->summary();
}

test('empty store renders with zeros', function () {
    $m = metrics();

    expect($m['average_order_value'])->toBe('0.00')
        ->and($m['revenue_total'])->toBe('0.00')
        ->and($m['revenue_today'])->toBe('0.00')
        ->and($m['revenue_month'])->toBe('0.00')
        ->and($m['orders_count'])->toBe(0)
        ->and($m['revenue_chart'])->toHaveCount(30)
        ->and(collect($m['revenue_chart'])->sum('total'))->toEqual(0)
        ->and($m['top_products'])->toBe([])
        ->and($m['latest_orders'])->toBe([]);

    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
});

test('revenue ignores pending and cancelled', function () {
    Order::factory()->paid()->create(['total' => 100, 'subtotal' => 100]);
    Order::factory()->completed()->create(['total' => 50, 'subtotal' => 50]);
    Order::factory()->pending()->create(['total' => 70, 'subtotal' => 70]);
    Order::factory()->cancelled()->create(['total' => 30, 'subtotal' => 30]);

    $m = metrics();

    expect($m['revenue_total'])->toBe('150.00')
        ->and($m['orders_count'])->toBe(2)
        ->and($m['average_order_value'])->toBe('75.00');
});

test('revenue today vs month', function () {
    $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));

    Order::factory()->paid()->create(['total' => 10, 'paid_at' => now()->setTime(1, 0)]);
    Order::factory()->paid()->create(['total' => 20, 'paid_at' => now()->subDays(3)]);
    Order::factory()->paid()->create(['total' => 40, 'paid_at' => now()->subMonth()]);
    // no paid_at: falls back to created_at
    Order::factory()->paid()->create(['total' => 5, 'paid_at' => null, 'created_at' => now()->subHour()]);

    $m = metrics();

    expect($m['revenue_today'])->toBe('15.00')
        ->and($m['revenue_month'])->toBe('35.00')
        ->and($m['revenue_total'])->toBe('75.00');

    $chart = collect($m['revenue_chart']);
    expect($chart->last()['date'])->toBe('2026-06-15')
        ->and($chart->last()['total'])->toEqual(15)
        ->and($chart->first()['date'])->toBe('2026-05-17')
        ->and($chart->firstWhere('date', '2026-06-12')['total'])->toEqual(20)
        ->and($chart->sum('total'))->toEqual(35);
});

test('top products ordered by revenue', function () {
    $order = Order::factory()->paid()->create();
    $pending = Order::factory()->pending()->create();
    $a = Product::factory()->create(['name' => 'Alpha']);
    $b = Product::factory()->create(['name' => 'Beta']);
    $c = Product::factory()->create(['name' => 'Gamma']);

    foreach ([[$a, 1, 10], [$b, 2, 100], [$c, 1, 50]] as [$p, $q, $line]) {
        OrderItem::factory()->create([
            'order_id' => $order->id, 'product_id' => $p->id, 'product_name' => $p->name,
            'quantity' => $q, 'line_total' => $line,
        ]);
    }
    OrderItem::factory()->create([
        'order_id' => $pending->id, 'product_id' => $a->id, 'product_name' => 'Alpha',
        'quantity' => 9, 'line_total' => 999,
    ]);

    $top = metrics()['top_products'];

    expect(array_column($top, 'name'))->toBe(['Beta', 'Gamma', 'Alpha'])
        ->and($top[0]['quantity'])->toBe(2)
        ->and($top[0]['revenue'])->toBe('100.00');
});

test('top sellers use shop name then name', function () {
    $shop = User::factory()->seller()->create(['name' => 'Sam', 'shop_name' => 'Sam Shop']);
    $plain = User::factory()->seller()->create(['name' => 'Pat', 'shop_name' => null]);
    $order = Order::factory()->paid()->create();
    OrderItem::factory()->create(['order_id' => $order->id, 'seller_id' => $shop->id, 'line_total' => 80]);
    OrderItem::factory()->create(['order_id' => $order->id, 'seller_id' => $plain->id, 'line_total' => 20]);

    $sellers = metrics()['top_sellers'];

    expect(array_column($sellers, 'name'))->toBe(['Sam Shop', 'Pat'])
        ->and($sellers[0]['revenue'])->toBe('80.00');
});

test('low stock uses threshold setting', function () {
    $low = Product::factory()->create(['name' => 'Eight', 'stock' => 8]);
    $out = Product::factory()->create(['name' => 'Gone', 'stock' => 0]);

    expect(metrics()['low_stock'])->toBe([['id' => $out->id, 'name' => 'Gone', 'stock' => 0]])
        ->and(metrics()['out_of_stock_count'])->toBe(1)
        ->and(metrics()['low_stock_count'])->toBe(0);

    app(Settings::class)->set(['low_stock_threshold' => 10]);

    $m = metrics();
    expect($m['low_stock'])->toBe([
        ['id' => $out->id, 'name' => 'Gone', 'stock' => 0],
        ['id' => $low->id, 'name' => 'Eight', 'stock' => 8],
    ])->and($m['low_stock_count'])->toBe(1)
        ->and($m['out_of_stock_count'])->toBe(1);
});

test('counts new customers and sellers this month and latest orders', function () {
    User::factory()->customer()->create();
    User::factory()->customer()->create(['created_at' => now()->subMonths(2)]);
    User::factory()->seller()->create();
    Order::factory()->count(12)->create();

    $m = metrics();

    expect($m['new_customers_month'])->toBe(13) // 1 explicit + 12 from the order factories
        ->and($m['new_sellers_month'])->toBe(1)
        ->and($m['latest_orders'])->toHaveCount(10)
        ->and($m['latest_orders'][0])->toHaveKeys(['id', 'number', 'customer_name', 'total', 'status', 'created_at']);
});

test('page receives metrics prop', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Dashboard')
            ->has('metrics.revenue_chart', 30)
            ->where('metrics.average_order_value', '0.00'));
});

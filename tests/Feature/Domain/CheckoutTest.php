<?php

use App\Actions\Orders\PayOrder;
use App\Actions\Orders\PlaceOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\CartEmptyException;
use App\Exceptions\Domain\InsufficientStockException;
use App\Exceptions\Domain\OrderNotPayableException;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function cartWith(User $customer, Product $product, int $qty): void
{
    CartItem::create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => $qty]);
}

test('place order snapshots prices and leaves stock untouched', function () {
    $customer = User::factory()->customer()->create();
    $seller = User::factory()->seller()->create();
    $a = Product::factory()->for($seller, 'seller')->create(['price' => '10.10', 'stock' => 5, 'name' => 'Alpha']);
    $b = Product::factory()->for($seller, 'seller')->create(['price' => '0.33', 'stock' => 5, 'name' => 'Beta']);
    cartWith($customer, $a, 3);
    cartWith($customer, $b, 3);

    $order = app(PlaceOrder::class)->handle($customer);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($order->subtotal)->toBe('31.29')
        ->and($order->total)->toBe('31.29')
        ->and($order->items)->toHaveCount(2);

    $item = $order->items->firstWhere('product_id', $a->id);
    expect($item->product_name)->toBe('Alpha')
        ->and($item->unit_price)->toBe('10.10')
        ->and($item->line_total)->toBe('30.30')
        ->and($item->seller_id)->toBe($seller->id);

    $a->update(['price' => '99.00', 'name' => 'Changed']);
    expect($item->fresh()->unit_price)->toBe('10.10')
        ->and($item->fresh()->product_name)->toBe('Alpha')
        ->and($b->fresh()->stock)->toBe(5)
        ->and(CartItem::where('user_id', $customer->id)->count())->toBe(2);
});

test('empty cart throws CartEmptyException', function () {
    $customer = User::factory()->customer()->create();

    expect(fn () => app(PlaceOrder::class)->handle($customer))->toThrow(CartEmptyException::class);
    expect(Order::count())->toBe(0);
});

test('place order collects all offending products into one exception', function () {
    $customer = User::factory()->customer()->create();
    $ok = Product::factory()->create(['stock' => 5]);
    $short = Product::factory()->create(['stock' => 5]);
    $inactive = Product::factory()->create(['stock' => 5]);
    cartWith($customer, $ok, 1);
    cartWith($customer, $short, 5);
    cartWith($customer, $inactive, 1);
    $short->update(['stock' => 2]);
    $inactive->update(['status' => 'inactive']);

    try {
        app(PlaceOrder::class)->handle($customer);
        $this->fail('expected exception');
    } catch (InsufficientStockException $e) {
        expect($e->productIds)->toEqualCanonicalizing([$short->id, $inactive->id]);
    }
    expect(Order::count())->toBe(0);
});

test('pay marks order paid, records test payment, decrements stock, clears cart', function () {
    $customer = User::factory()->customer()->create();
    $product = Product::factory()->create(['price' => '4.50', 'stock' => 10]);
    cartWith($customer, $product, 3);
    $order = app(PlaceOrder::class)->handle($customer);

    $paid = app(PayOrder::class)->handle($order);

    expect($paid->status)->toBe(OrderStatus::Paid)
        ->and($paid->payment_status)->toBe(PaymentStatus::Paid)
        ->and($paid->paid_at)->not->toBeNull()
        ->and($product->fresh()->stock)->toBe(7)
        ->and(CartItem::where('user_id', $customer->id)->count())->toBe(0);

    $payment = Payment::where('order_id', $order->id)->sole();
    expect($payment->method)->toBe('test')
        ->and($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->amount)->toBe('13.50')
        ->and($payment->reference)->toMatch('/^TEST-[A-Z0-9]{12}$/');
});

test('paying twice throws OrderNotPayableException and stock decremented once', function () {
    $customer = User::factory()->customer()->create();
    $product = Product::factory()->create(['stock' => 10]);
    cartWith($customer, $product, 2);
    $order = app(PlaceOrder::class)->handle($customer);

    app(PayOrder::class)->handle($order);

    // Stale instance still says pending: the locked re-fetch must catch it.
    expect(fn () => app(PayOrder::class)->handle($order))->toThrow(OrderNotPayableException::class);
    expect($product->fresh()->stock)->toBe(8)
        ->and(Payment::count())->toBe(1);
});

test('cancelled order cannot be paid', function () {
    $order = Order::factory()->cancelled()->create();

    expect(fn () => app(PayOrder::class)->handle($order))->toThrow(OrderNotPayableException::class);
});

test('last unit: second pay throws InsufficientStockException and writes nothing', function () {
    $product = Product::factory()->create(['stock' => 1]);
    $c1 = User::factory()->customer()->create();
    $c2 = User::factory()->customer()->create();
    cartWith($c1, $product, 1);
    cartWith($c2, $product, 1);
    $o1 = app(PlaceOrder::class)->handle($c1);
    $o2 = app(PlaceOrder::class)->handle($c2);

    app(PayOrder::class)->handle($o1);

    expect(fn () => app(PayOrder::class)->handle($o2))->toThrow(InsufficientStockException::class);
    expect($product->fresh()->stock)->toBe(0)
        ->and($o2->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($o2->fresh()->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and(Payment::where('order_id', $o2->id)->count())->toBe(0)
        ->and(Payment::count())->toBe(1)
        ->and(CartItem::where('user_id', $c2->id)->count())->toBe(1);
});

test('pay refuses when a product was soft-deleted after ordering', function () {
    $customer = User::factory()->customer()->create();
    $product = Product::factory()->create(['stock' => 5]);
    cartWith($customer, $product, 1);
    $order = app(PlaceOrder::class)->handle($customer);
    $product->delete();

    expect(fn () => app(PayOrder::class)->handle($order))->toThrow(InsufficientStockException::class);
    expect(Payment::count())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('checkout rejects product whose seller was suspended after it was carted', function () {
    $customer = User::factory()->customer()->create();
    $seller = User::factory()->seller()->create();
    $product = Product::factory()->for($seller, 'seller')->create(['stock' => 5]);
    app(Cart::class)->add($customer, $product, 1);
    $seller->forceFill(['status' => 'suspended'])->save();

    try {
        app(PlaceOrder::class)->handle($customer);
        $this->fail('expected exception');
    } catch (InsufficientStockException $e) {
        expect($e->productIds)->toBe([$product->id]);
    }
    expect(Order::count())->toBe(0);
});

test('pay refuses with InsufficientStockException when a product was force-deleted', function () {
    $customer = User::factory()->customer()->create();
    $product = Product::factory()->create(['stock' => 5]);
    cartWith($customer, $product, 1);
    $order = app(PlaceOrder::class)->handle($customer);
    $product->forceDelete();

    expect($order->items()->first()->product_id)->toBeNull();
    expect(fn () => app(PayOrder::class)->handle($order))->toThrow(InsufficientStockException::class);
    expect(Payment::count())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending);
});

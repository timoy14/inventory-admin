<?php

use App\Actions\Orders\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\InvalidStatusTransitionException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('pending → cancelled ok', function () {
    $order = Order::factory()->pending()->create();

    $result = app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

    expect($result->status)->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

test('paid → completed ok', function () {
    $order = Order::factory()->paid()->create();

    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Completed);

    expect($order->fresh()->status)->toBe(OrderStatus::Completed);
});

test('paid → cancelled restores stock and voids payment', function () {
    $live = Product::factory()->create(['stock' => 3]);
    $deleted = Product::factory()->create(['stock' => 1]);
    $deleted->delete();
    $order = Order::factory()->paid()->create();
    OrderItem::factory()->for($order)->create(['product_id' => $live->id, 'quantity' => 2]);
    OrderItem::factory()->for($order)->create(['product_id' => $deleted->id, 'quantity' => 4]);
    OrderItem::factory()->for($order)->create(['product_id' => null, 'quantity' => 9]);
    $payment = Payment::factory()->for($order)->create(['status' => PaymentStatus::Paid]);

    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

    expect($live->fresh()->stock)->toBe(5)
        ->and(Product::withTrashed()->find($deleted->id)->stock)->toBe(5)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Voided)
        ->and($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->payment_status)->toBe(PaymentStatus::Voided);
});

test('pending cancel does not touch stock', function () {
    $product = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->pending()->create();
    OrderItem::factory()->for($order)->create(['product_id' => $product->id, 'quantity' => 2]);

    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

    expect($product->fresh()->stock)->toBe(3);
});

test('completed → cancelled throws', function () {
    $order = Order::factory()->completed()->create();

    expect(fn () => app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled))
        ->toThrow(InvalidStatusTransitionException::class);
});

test('pending → paid via ChangeOrderStatus throws', function () {
    $order = Order::factory()->pending()->create();

    expect(fn () => app(ChangeOrderStatus::class)->handle($order, OrderStatus::Paid))
        ->toThrow(InvalidStatusTransitionException::class);
    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

test('a stale instance cannot cancel an already cancelled paid order twice', function () {
    $product = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->paid()->create();
    OrderItem::factory()->for($order)->create(['product_id' => $product->id, 'quantity' => 2]);
    $stale = Order::find($order->id);

    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

    expect(fn () => app(ChangeOrderStatus::class)->handle($stale, OrderStatus::Cancelled))
        ->toThrow(InvalidStatusTransitionException::class);
    expect($product->fresh()->stock)->toBe(5);
});

test('cancelled paid order excluded from Order::revenue()', function () {
    $order = Order::factory()->paid()->create(['total' => '50.00', 'subtotal' => '50.00']);
    expect(Order::revenue()->sum('total'))->toEqual(50);

    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

    expect(Order::revenue()->count())->toBe(0);
});

test('cancelling a paid order whose product was force-deleted still restores the others', function () {
    $kept = Product::factory()->create(['stock' => 3]);
    $gone = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->paid()->create();
    OrderItem::factory()->for($order)->create(['product_id' => $kept->id, 'quantity' => 2]);
    OrderItem::factory()->for($order)->create(['product_id' => $gone->id, 'quantity' => 2]);
    Payment::factory()->for($order)->create();
    $gone->forceDelete();

    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled);

    expect($kept->fresh()->stock)->toBe(5)
        ->and($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

test('a customer cannot cancel an order that was paid after they loaded it', function () {
    $product = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->pending()->create();
    OrderItem::factory()->for($order)->create(['product_id' => $product->id, 'quantity' => 2]);
    $payment = Payment::factory()->for($order)->create(['status' => PaymentStatus::Paid]);
    $stale = Order::find($order->id);
    $order->forceFill(['status' => OrderStatus::Paid, 'payment_status' => PaymentStatus::Paid])->save();

    expect(fn () => app(ChangeOrderStatus::class)->handle($stale, OrderStatus::Cancelled, $order->customer))
        ->toThrow(InvalidStatusTransitionException::class);

    expect($product->fresh()->stock)->toBe(3)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

test('an admin may still cancel a paid order', function () {
    $order = Order::factory()->paid()->create();
    $admin = User::factory()->admin()->create();

    app(ChangeOrderStatus::class)->handle($order, OrderStatus::Cancelled, $admin);

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
});

<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Like;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'))?->value;
        $search = trim((string) $request->query('search', ''));
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        $orders = Order::query()
            ->with('customer:id,name')
            ->withCount('items')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($w) => Like::search($w, $search, ['number'])
                    ->orWhereHas('customer', fn ($c) => Like::search($c, $search, ['name', 'email'])));
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Order $o) => [
                'id' => $o->id,
                'number' => $o->number,
                'customer_name' => $o->customer?->name,
                'items_count' => $o->items_count,
                'total' => $o->total,
                'status' => $o->status->value,
                'payment_status' => $o->payment_status->value,
                'created_at' => $o->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/orders/Index', [
            'orders' => $orders,
            'filters' => [
                'search' => $search === '' ? null : $search,
                'status' => $status,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load(['customer', 'items.product:id,deleted_at', 'payment']);

        return Inertia::render('admin/orders/Show', [
            'order' => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'subtotal' => $order->subtotal,
                'total' => $order->total,
                'paid_at' => $order->paid_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
                // Snapshot columns only; the live product is used just to decide whether to link.
                'items' => $order->items->map(fn (OrderItem $i) => [
                    'id' => $i->id,
                    'product_name' => $i->product_name,
                    'unit_price' => $i->unit_price,
                    'quantity' => $i->quantity,
                    'line_total' => $i->line_total,
                    'product_url' => $i->product && ! $i->product->trashed()
                        ? "/admin/products/{$i->product->id}/edit"
                        : null,
                ])->values(),
            ],
            'customer' => $order->customer ? [
                'id' => $order->customer->id,
                'name' => $order->customer->name,
                'email' => $order->customer->email,
                'phone' => $order->customer->phone,
                'status' => $order->customer->status->value,
                'created_at' => $order->customer->created_at?->toIso8601String(),
            ] : null,
            'payment' => $order->payment ? [
                'method' => $order->payment->method,
                'reference' => $order->payment->reference,
                'status' => $order->payment->status->value,
                'amount' => $order->payment->amount,
                'created_at' => $order->payment->created_at?->toIso8601String(),
            ] : null,
            'allowed_transitions' => array_map(
                fn (OrderStatus $s) => $s->value,
                ChangeOrderStatus::allowedFrom($order->status),
            ),
        ]);
    }

    public function status(Request $request, Order $order, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)]]);

        $changeStatus->handle($order, OrderStatus::from($data['status']));

        return back()->with('success', 'Order status updated.');
    }

    /** Valid Y-m-d string or null; bad input is ignored. */
    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value)->format('Y-m-d') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }
}

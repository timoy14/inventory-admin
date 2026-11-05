<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\ChangeOrderStatus;
use App\Actions\Orders\PayOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->where('customer_id', $request->user()->id)
            ->with('items')
            ->orderByDesc('id')
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('items'));
    }

    public function pay(Request $request, Order $order, PayOrder $payOrder, Settings $settings): JsonResponse
    {
        Gate::authorize('pay', $order);

        $paid = $payOrder->handle($order)->load(['items', 'payment']);

        return response()->json([
            'order' => (new OrderResource($paid))->resolve($request),
            'payment' => ['reference' => $paid->payment->reference, 'method' => $paid->payment->method],
            'test_mode_message' => $settings->get('test_mode_message'),
        ]);
    }

    public function cancel(Request $request, Order $order, ChangeOrderStatus $changeStatus): OrderResource
    {
        Gate::authorize('cancel', $order);

        return new OrderResource($changeStatus->handle($order, OrderStatus::Cancelled, $request->user())->load('items'));
    }
}

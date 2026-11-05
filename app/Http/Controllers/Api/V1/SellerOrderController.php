<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SellerOrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SellerOrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $sellerId = $request->user()->id;

        $orders = Order::query()
            ->whereHas('items', fn ($q) => $q->where('seller_id', $sellerId))
            ->with([
                'customer:id,name',
                // Only this seller's lines are ever loaded.
                'items' => fn ($q) => $q->where('seller_id', $sellerId)->orderBy('id'),
            ])
            ->orderByDesc('id')
            ->paginate(20);

        return SellerOrderResource::collection($orders);
    }
}

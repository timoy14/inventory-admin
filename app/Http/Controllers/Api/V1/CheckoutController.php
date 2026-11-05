<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Orders\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __invoke(Request $request, PlaceOrder $placeOrder, Settings $settings): JsonResponse
    {
        $order = $placeOrder->handle($request->user());

        return response()->json([
            'order' => (new OrderResource($order))->resolve($request),
            'test_mode_message' => $settings->get('test_mode_message'),
        ], 201);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Settings;
use Illuminate\Http\JsonResponse;

class PublicSettingController extends Controller
{
    public function __invoke(Settings $settings): JsonResponse
    {
        return response()->json($settings->public());
    }
}

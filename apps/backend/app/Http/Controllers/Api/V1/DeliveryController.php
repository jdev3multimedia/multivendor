<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Delivery\Models\DeliveryAssignment;
use App\Domain\Delivery\Models\Rider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryController
{
    public function index(Request $request): JsonResponse
    {
        $rider = Rider::query()->where('api_token', $request->bearerToken())->first();
        if ($rider === null) {
            abort(401);
        }

        $rows = DeliveryAssignment::query()->where('rider_id', $rider->id)->get(['id', 'order_suborder_id', 'status']);

        return response()->json(['data' => $rows]);
    }

    public function accept(Request $request, DeliveryAssignment $assignment): JsonResponse
    {
        $rider = Rider::query()->where('api_token', $request->bearerToken())->first();
        if ($rider === null || $assignment->rider_id !== $rider->id) {
            abort(404);
        }
        $assignment->update(['status' => 'accepted']);

        return response()->json(['status' => 'accepted']);
    }
}

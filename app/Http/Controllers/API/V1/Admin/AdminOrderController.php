<?php

namespace App\Http\Controllers\API\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,completed,cancelled,refunded',
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        return response()->json([
            'data' => [
                'id'         => $order->id,
                'status'     => $order->status,
                'updated_at' => $order->updated_at,
            ],
            'message' => 'Order status updated',
        ]);
    }
}

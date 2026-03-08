<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();

        $query = Order::with('product', 'buyer.profile', 'seller.profile')
            ->where(function ($q) use ($user) {
                $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id);
            });

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate($request->integer('per_page', 20));

        return response()->json([
            'data'    => OrderResource::collection($orders),
            'message' => 'Orders retrieved',
            'meta'    => [
                'current_page' => $orders->currentPage(),
                'per_page'     => $orders->perPage(),
                'total'        => $orders->total(),
                'last_page'    => $orders->lastPage(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $user  = auth()->user();
        $order = Order::with('product', 'buyer.profile', 'seller.profile')->findOrFail($id);

        if ($order->buyer_id !== $user->id && $order->seller_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'You do not have permission to perform this action.'], 403);
        }

        return response()->json(['data' => new OrderResource($order)]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $user    = auth()->user();
        $product = Product::findOrFail($request->product_id);

        if ($product->status !== 'active' || $product->approval_status !== 'approved') {
            return response()->json(['message' => 'Product is not available for purchase.'], 422);
        }

        $order = Order::create([
            'buyer_id'          => $user->id,
            'seller_id'         => $request->seller_id,
            'product_id'        => $request->product_id,
            'amount'            => $request->amount,
            'status'            => 'pending',
            'payment_reference' => $request->payment_reference,
        ]);

        return response()->json([
            'data'    => new OrderResource($order->load('product', 'seller.profile')),
            'message' => 'Order created',
        ], 201);
    }
}

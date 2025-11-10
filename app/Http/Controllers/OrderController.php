<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        if ($user->role === 'customer') {
            $orders = Order::with(['umkm', 'items.product', 'courier'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            $orders = Order::with(['user', 'items.product', 'courier'])
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $request->validate([
            'umkm_id' => 'required|exists:umkms,id',
            'delivery_address' => 'required|string',
            'delivery_latitude' => 'required|numeric',
            'delivery_longitude' => 'required|numeric',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request) {
            // Get cart items for this UMKM
            $cartItems = Cart::with('product')
                ->where('user_id', $request->user()->id)
                ->whereHas('product', function ($query) use ($request) {
                    $query->where('umkm_id', $request->umkm_id);
                })
                ->get();

            if ($cartItems->isEmpty()) {
                return response()->json(['message' => 'Cart is empty for this UMKM'], 400);
            }

            // Calculate total amount
            $totalAmount = 0;
            foreach ($cartItems as $cartItem) {
                $totalAmount += $cartItem->product->price * $cartItem->quantity;
            }

            // Create order
            $order = Order::create([
                'user_id' => $request->user()->id,
                'umkm_id' => $request->umkm_id,
                'total_amount' => $totalAmount,
                'delivery_address' => $request->delivery_address,
                'delivery_latitude' => $request->delivery_latitude,
                'delivery_longitude' => $request->delivery_longitude,
                'notes' => $request->notes,
                'status' => 'pending',
                'payment_status' => 'pending',
            ]);

            // Create order items and update product stock
            foreach ($cartItems as $cartItem) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product_id,
                    'quantity' => $cartItem->quantity,
                    'price' => $cartItem->product->price,
                ]);

                // Update product stock
                $product = Product::find($cartItem->product_id);
                $product->decrement('stock', $cartItem->quantity);
            }

            // Clear cart for this UMKM
            Cart::where('user_id', $request->user()->id)
                ->whereHas('product', function ($query) use ($request) {
                    $query->where('umkm_id', $request->umkm_id);
                })
                ->delete();

            return response()->json($order->load('items.product'), 201);
        });
    }

    public function show(Order $order)
    {
        // Authorization check
        if ($order->user_id !== request()->user()->id && 
            $order->umkm->user_id !== request()->user()->id &&
            $order->courier_id !== request()->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($order->load(['user', 'umkm', 'items.product', 'courier']));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,processing,on_delivery,delivered,cancelled',
        ]);

        // Authorization - only UMKM owner or courier can update status
        $user = $request->user();
        if ($order->umkm->user_id !== $user->id && $order->courier_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $order->update(['status' => $request->status]);

        return response()->json($order);
    }

    public function assignCourier(Request $request, Order $order)
    {
        $request->validate([
            'courier_id' => 'required|exists:users,id',
        ]);

        // Authorization - only UMKM owner can assign courier
        if ($order->umkm->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $order->update(['courier_id' => $request->courier_id]);

        return response()->json($order);
    }

    public function umkmOrders(Request $request)
    {
        $user = $request->user();
        
        $orders = Order::with(['user', 'items.product', 'courier'])
            ->whereHas('umkm', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function courierOrders(Request $request)
    {
        $orders = Order::with(['user', 'umkm', 'items.product'])
            ->where('courier_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function updateDeliveryStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:on_delivery,delivered',
        ]);

        // Authorization - only assigned courier can update delivery status
        if ($order->courier_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $order->update(['status' => $request->status]);

        return response()->json($order);
    }
}
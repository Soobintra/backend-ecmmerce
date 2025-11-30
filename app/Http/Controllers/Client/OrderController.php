<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Exception;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderController extends Controller
{
    /**
     * 🛒 Create new order
     */
    public function store(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.price' => 'required|numeric',
            'items.*.quantity' => 'required|integer|min:1',
            'delivery_fee' => 'required|numeric',
            'payment_method' => 'required|string|in:cash,aba',
            'delivery_address' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:20',
        ]);

        try {
            DB::beginTransaction();

            $total = collect($validated['items'])->sum(fn($i) => $i['price'] * $i['quantity']);
            $grandTotal = $total + $validated['delivery_fee'];

            $order = Order::create([
                'user_id' => $user->id,
                'order_code' => strtoupper(Str::random(8)),
                'total' => $total,
                'delivery_fee' => $validated['delivery_fee'],
                'grand_total' => $grandTotal,
                'payment_method' => $validated['payment_method'],
                'status' => 'pending',
                'delivery_address' => $validated['delivery_address'] ?? $user->address,
                'contact_phone' => $validated['contact_phone'] ?? $user->phone,
            ]);

            foreach ($validated['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['price'] * $item['quantity'],
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Order placed successfully.',
                'order' => $order->load('items.product'),
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 📦 Get all orders of the authenticated client
     */
    public function index()
    {
        try {
            $user = Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
            }

            $orders = Order::with(['items.product'])
                ->where('user_id', $user->id)
                ->orderBy('ordered_at', 'desc')
                ->get();

            return response()->json([
                'status' => true,
                'orders' => $orders,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed to fetch orders'], 500);
        }
    }

    /**
     * 🔍 Get a single order detail (only if belongs to user)
     */
    public function show($orderCode)
    {
        try {
            $user = Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
            }

            $order = Order::with(['items.product'])
                ->where('user_id', $user->id)
                ->where('order_code', $orderCode)
                ->first();

            if (!$order) {
                return response()->json(['status' => false, 'message' => 'Order not found'], 404);
            }

            return response()->json([
                'status' => true,
                'order' => $order,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => 'Failed to fetch order details'], 500);
        }
    }
    public function downloadReceipt($id)
{
    $user = Auth::guard('api')->user();
    if (!$user) {
        return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
    }

    $order = Order::with(['items.product'])->where('user_id', $user->id)->findOrFail($id);

    // ✅ Generate PDF view
    $pdf = Pdf::loadView('pdf.receipt', ['order' => $order, 'user' => $user]);

    // ✅ Return PDF as download
    return $pdf->download("Order-{$order->order_code}.pdf");
}
}

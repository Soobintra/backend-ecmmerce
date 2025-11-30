<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ClientCartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class ClientCartController extends Controller
{

    public function index()
{
    try {
        $user = Auth::guard('api')->user();

        if (!$user) {
            return response()->json([
                'status'  => true,
                'cart'    => [],
                'message' => 'Guest user - no cart data',
            ], 200);
        }

        $cartItems = \App\Models\ClientCartItem::with('product')
            ->where('user_id', $user->id)
            ->get()
            ->map(function ($item) {
                $product = $item->product;

                return [
                    'id'          => $item->id,
                    'product_id'  => $item->product_id,
                    'quantity'    => (int) $item->quantity,
                    'price'       => (float) ($product->price ?? $item->price ?? 0),
                    'total'       => round(($product->price ?? $item->price ?? 0) * $item->quantity, 2),
                    'product' => [
                        'id'          => $product->id ?? null,
                        'name'        => $product->name ?? 'Unknown Product',
                        'sku'         => $product->sku ?? null,
                        'price'       => (float) ($product->price ?? 0),
                        'image'       => $product->image ?? null,
                        'description' => $product->description ?? '',
                        'active'      => (bool) ($product->active ?? false),
                    ],
                ];
            });

        return response()->json([
            'status' => true,
            'cart'   => $cartItems,
        ], 200);

    } catch (\Exception $e) {
        \Log::error('Cart fetch error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
        ]);

        return response()->json([
            'status'  => false,
            'message' => 'Server error while fetching cart data.',
        ], 500);
    }
}
    public function store(Request $request)
    {
        try {
            $user = Auth::guard('api')->user();
            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthorized. Please login first.',
                ], 401);
            }

            $request->validate([
                'product_id' => 'required|exists:products,id',
                'quantity' => 'nullable|integer|min:1',
            ]);

            $product = Product::findOrFail($request->product_id);
            $quantity = $request->quantity ?? 1;

            $cartItem = ClientCartItem::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                ],
                [
                    'quantity' => $quantity,
                    'price' => $product->price,
                    'total' => $product->price * $quantity,
                ]
            );

            return response()->json([
                'status' => true,
                'message' => 'Product added to cart successfully.',
                'cartItem' => $cartItem,
            ], 200);

        } catch (Exception $e) {
            Log::error('Cart store error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Unable to add product to cart.',
            ], 500);
        }
    }


    public function update(Request $request, $id)
    {
        try {
            $user = Auth::guard('api')->user();
            if (!$user) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Unauthorized access.',
                ], 401);
            }

            $validated = $request->validate([
                'quantity' => 'required|integer|min:1',
            ]);

            $cartItem = ClientCartItem::where('id', $id)
                ->where('user_id', $user->id)
                ->first();

            if (!$cartItem) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Cart item not found or unauthorized.',
                ], 404);
            }

            $cartItem->quantity = $validated['quantity'];
            $cartItem->total = $cartItem->price * $validated['quantity'];
            $cartItem->save();

            return response()->json([
                'status'   => true,
                'message'  => 'Cart item updated successfully.',
                'cartItem' => [
                    'id'         => $cartItem->id,
                    'product_id' => $cartItem->product_id,
                    'quantity'   => $cartItem->quantity,
                    'total'      => $cartItem->total,
                ],
            ], 200);

        } catch (Exception $e) {
            Log::error('Cart update error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Unable to update item. Please try again later.',
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $user = Auth::guard('api')->user();
            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthorized',
                ], 401);
            }

            $deleted = ClientCartItem::where('id', $id)
                ->where('user_id', $user->id)
                ->delete();

            if (!$deleted) {
                return response()->json([
                    'status' => false,
                    'message' => 'Item not found',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'message' => 'Item removed from cart',
            ], 200);

        } catch (Exception $e) {
            Log::error('Cart delete error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Unable to remove item',
            ], 500);
        }
    }
public function count()
{
    try {
        $user = Auth::guard('api')->user();

        if (!$user) {
            return response()->json([
                'status' => true,
                'count' => 0,
                'message' => 'Guest user',
            ], 200);
        }

        $count = ClientCartItem::where('user_id', $user->id)->count();

        return response()->json([
            'status' => true,
            'count' => $count,
        ], 200);

    } catch (Exception $e) {
        \Log::error('Cart count error: ' . $e->getMessage());
        return response()->json([
            'status' => false,
            'count' => 0,
            'message' => 'Unable to get cart count',
        ], 500);
    }
}
public function updateQuantity(Request $request, $productId)
{
    try {
        $user = Auth::guard('api')->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized access.',
            ], 401);
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cartItem = ClientCartItem::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if (!$cartItem) {
            return response()->json([
                'status' => false,
                'message' => 'Cart item not found.',
            ], 404);
        }

        $cartItem->quantity = $validated['quantity'];
        $cartItem->total = $cartItem->price * $validated['quantity'];
        $cartItem->save();

        return response()->json([
            'status' => true,
            'message' => 'Cart quantity updated successfully.',
            'cartItem' => [
                'id' => $cartItem->id,
                'product_id' => $cartItem->product_id,
                'quantity' => $cartItem->quantity,
                'total' => $cartItem->total,
            ],
        ], 200);

    } catch (Exception $e) {
        \Log::error('Cart quantity update error: ' . $e->getMessage());
        return response()->json([
            'status' => false,
            'message' => 'Unable to update cart quantity. Please try again later.',
        ], 500);
    }
}

}

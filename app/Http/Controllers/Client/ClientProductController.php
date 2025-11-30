<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ClientCartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class ClientProductController extends Controller
{
    /**
     * 🛍️ Get all active products with category and brand
     */
    public function index()
    {
        try {
            $products = Product::with(['category', 'brand'])
                ->select(
                    'id',
                    'category_id',
                    'brand_id',
                    'name',
                    'size',
                    'type',
                    'color',
                    'tage',
                    'price',
                    'active',
                    'image',
                    'description'
                )
                ->where('active', true)
                ->get()
                ->map(function ($product) {
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'size' => $product->size,
                        'type' => $product->type,
                        'color' => $product->color,
                        'tage' => $product->tage,
                        'price' => (float) $product->price,
                        'image' => $product->image,
                        'description' => $product->description,
                        'active' => (bool) $product->active,

                        // 🏷️ Category
                        'category' => $product->category
                            ? [
                                'id' => $product->category->id,
                                'name' => $product->category->name,
                            ]
                            : null,

                        // 👕 Brand
                        'brand' => $product->brand
                            ? [
                                'id' => $product->brand->id,
                                'name' => $product->brand->name,
                                'symbol' => $product->brand->symbol ?? null,
                            ]
                            : null,
                    ];
                });

            return response()->json([
                'status' => true,
                'products' => $products,
            ]);
        } catch (Exception $e) {
            Log::error('Product fetch error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch products',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 🧾 Show single product detail
     */
    public function show($id)
    {
        try {
            $product = Product::with(['category', 'brand'])
                ->where('active', 1)
                ->findOrFail($id);

            $productData = [
                'id' => $product->id,
                'name' => $product->name,
                'size' => $product->size,
                'type' => $product->type,
                'color' => $product->color,
                'tage' => $product->tage,
                'price' => (float) $product->price,
                'description' => $product->description,
                'image' => $product->image,
                'active' => (bool) $product->active,
                'category' => $product->category
                    ? [
                        'id' => $product->category->id,
                        'name' => $product->category->name,
                    ]
                    : null,
                'brand' => $product->brand
                    ? [
                        'id' => $product->brand->id,
                        'name' => $product->brand->name,
                        'symbol' => $product->brand->symbol ?? null,
                    ]
                    : null,
            ];

            return response()->json([
                'status' => true,
                'message' => 'Product details fetched successfully',
                'product' => $productData,
            ]);
        } catch (Exception $e) {
            Log::error('Product show error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Product not found or inactive.',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * 🛒 Update cart item quantity
     */
    public function updateByProduct(Request $request, $productId)
    {
        try {
            $user = Auth::guard('api')->user();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'Please log in to update your cart.',
                ], 401);
            }

            $validated = $request->validate([
                'quantity' => 'required|integer|min:1',
            ]);

            $cartItem = ClientCartItem::where('user_id', $user->id)
                ->where('product_id', $productId)
                ->first();

            if (!$cartItem) {
                return response()->json(['message' => 'Cart item not found'], 404);
            }

            $cartItem->quantity = $validated['quantity'];
            $cartItem->total = $cartItem->price * $validated['quantity'];
            $cartItem->save();

            return response()->json([
                'status' => true,
                'message' => 'Cart quantity updated successfully',
                'cartItem' => $cartItem,
            ], 200);
        } catch (Exception $e) {
            Log::error('Cart update error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Failed to update cart quantity',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

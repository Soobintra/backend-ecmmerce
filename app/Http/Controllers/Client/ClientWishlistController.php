<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ClientWishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class ClientWishlistController extends Controller
{
    /**
     * 📦 Get all wishlist items for the logged-in user
     */
    public function index()
    {
        try {
            $user = Auth::guard('api')->user();

            if (!$user) {
                // Return empty list for guest users (avoid 500/401 crash)
                return response()->json([
                    'status' => true,
                    'wishlist' => [],
                    'message' => 'Guest user - no wishlist data',
                ], 200);
            }

            $wishlist = ClientWishlist::with('product')
                ->where('user_id', $user->id)
                ->get()
                ->map(function ($item) {
                    return [
                        'wishlist_id' => $item->id,
                        'product_id'  => $item->product->id ?? null,
                        'name'        => $item->product->name ?? 'Unknown Product',
                        'price'       => $item->product->price ?? 0,
                        'image'       => $item->product->image ?? null,
                    ];
                });

            return response()->json([
                'status' => true,
                'wishlist' => $wishlist,
            ], 200);

        } catch (Exception $e) {
            Log::error('Wishlist fetch error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Unable to fetch wishlist data',
            ], 500);
        }
    }

    /**
     * 💖 Add product to wishlist
     */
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
            ]);

            $wishlist = ClientWishlist::firstOrCreate([
                'user_id' => $user->id,
                'product_id' => $request->product_id,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Product added to wishlist successfully.',
                'wishlist' => $wishlist,
            ], 200);

        } catch (Exception $e) {
            Log::error('Wishlist store error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Unable to add product to wishlist.',
            ], 500);
        }
    }

    /**
     * ❌ Remove product from wishlist
     */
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

            $deleted = ClientWishlist::where('id', $id)
                ->where('user_id', $user->id)
                ->delete();

            if (!$deleted) {
                return response()->json([
                    'status' => false,
                    'message' => 'Item not found or already deleted',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'message' => 'Product removed from wishlist',
            ], 200);

        } catch (Exception $e) {
            Log::error('Wishlist delete error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Unable to remove product from wishlist',
            ], 500);
        }
    }

   public function count()
{
    try {
        $user = Auth::guard('api')->user();

        // 🧠 Safe for guest users
        if (!$user) {
            return response()->json([
                'status' => true,
                'count' => 0,
                'message' => 'Guest user',
            ], 200);
        }

        $count = \App\Models\ClientWishlist::where('user_id', $user->id)->count();

        return response()->json([
            'status' => true,
            'count' => $count,
        ], 200);

    } catch (Exception $e) {
        \Log::error('Wishlist count error: ' . $e->getMessage());
        return response()->json([
            'status' => false,
            'count' => 0,
            'message' => 'Unable to get wishlist count',
        ], 500);
    }
}

}

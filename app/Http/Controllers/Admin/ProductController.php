<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ClientCartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
class ProductController extends Controller
{
    // app/Http/Controllers/Admin/ProductController.php
    public function index(Request $request)
    {
        $query = Product::with(['category', 'brand']);

        if ($request->has('q') && $request->q != '') {
            $query->where('name', 'LIKE', '%' . $request->q . '%');
        }

        if ($request->has('categoryId') && $request->categoryId != 'All') {
            $query->where('category_id', $request->categoryId);
        }

        $perPage = $request->get('perPage', 10);

        $products = $query->orderBy('id', 'desc')->paginate($perPage);

        // ✅ Format image URLs properly
        $formattedProducts = $products->getCollection()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'size' => $product->size,
                'type' => $product->type,
                'color' => $product->color,
                'tage' => $product->tage,
                'price' => (float) $product->price,
                'active' => (bool) $product->active,
                'description' => $product->description,
                'image' => $product->image ? (str_starts_with($product->image, 'http') ? $product->image : asset('uploads/products/' . $product->image)) : null,
                'category' => $product->category ? [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                ] : null,
                'brand' => $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                ] : null,
            ];
        });

        return response()->json([
            'data' => $formattedProducts,
            'meta' => [
                'total' => $products->total(),
                'page' => $products->currentPage(),
                'perPage' => $products->perPage(),
            ]
        ]);
    }



    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'category_id' => 'required|exists:categories,id',
                'brand_id' => 'required|exists:brands,id',
                'size' => 'nullable|string|max:50',
                'type' => 'nullable|string|max:50',
                'color' => 'nullable|string|max:50',
                'tage' => 'nullable|string|max:50',
                'price' => 'required|numeric|min:0',
                'description' => 'nullable|string',
                'image' => 'nullable|image|max:2048',
            ]);

            // ✅ Handle file upload - save to public folder like update() does
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $filename = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
                $file->move(public_path('uploads/products'), $filename);
                $validated['image'] = $filename; // Save only filename
            }

            // ✅ Create product
            $product = Product::create($validated);
            $product->load(['category:id,name', 'brand:id,name']);

            // ✅ Return formatted response with proper image URL
            return response()->json([
                'message' => 'Product created successfully.',
                'id' => $product->id,
                'name' => $product->name,
                'size' => $product->size,
                'type' => $product->type,
                'color' => $product->color,
                'tage' => $product->tage,
                'price' => (float) $product->price,
                'active' => (bool) $product->active,
                'description' => $product->description,
                'image' => $product->image ? asset('uploads/products/' . $product->image) : null,
                'category' => $product->category ? [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                ] : null,
                'brand' => $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                ] : null,
            ], 201);

        } catch (\Exception $e) {
            \Log::error('Product store failed: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to create product',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|integer|exists:categories,id',
            'brand_id' => 'sometimes|required|integer|exists:brands,id',
            'price' => 'sometimes|required|numeric|min:0',
            'size' => 'nullable|string|max:50',
            'type' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
            'tage' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'active' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // ✅ Update normal fields
        $product->fill($validated);

        // ✅ Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image safely
            if ($product->image && file_exists(public_path('uploads/products/' . basename($product->image)))) {
                unlink(public_path('uploads/products/' . basename($product->image)));
            }

            $file = $request->file('image');
            $filename = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());
            $file->move(public_path('uploads/products'), $filename);

            // Save only the filename to DB (not the full URL)
            $product->image = $filename;
        }

        $product->save();

        // ✅ Build full response with proper image URL and relations
        $product->load(['category:id,name', 'brand:id,name'])
            ->loadSum('stocks as stock_qty', 'quantity');

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'size' => $product->size,
                'type' => $product->type,
                'color' => $product->color,
                'tage' => $product->tage,
                'price' => (float) $product->price,
                'active' => (bool) $product->active,
                'description' => $product->description,
                'image' => $product->image
                    ? asset('uploads/products/' . $product->image)
                    : null,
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
                    ]
                    : null,
                'stock_qty' => (int) ($product->stock_qty ?? 0),
            ],
        ]);
    }

    public function show(Product $product)
    {
        $product->load(['category:id,name', 'brand:id,name'])
            ->loadSum('stocks as stock_qty', 'quantity');

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'size' => $product->size,
                'type' => $product->type,
                'color' => $product->color,
                'tage' => $product->tage,
                'price' => (float) $product->price,
                'active' => (bool) $product->active,
                'image' => $product->image ? asset('uploads/products/' . $product->image) : null,
                'description' => $product->description ?? '',
                'category' => $product->category ? [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                ] : null,
                'brand' => $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                ] : null,
                'stock_qty' => (int) ($product->stock_qty ?? 0),
            ],
        ]);
    }

    public function destroy(Product $product)
    {
        try {
            // Delete the image file if it exists
            if ($product->image && !str_starts_with($product->image, 'http')) {
                $imagePath = public_path('uploads/products/' . $product->image);
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }

            // Delete the product
            $product->delete();

            return response()->json([
                'status' => true,
                'message' => 'Product deleted successfully',
            ]);

        } catch (\Exception $e) {
            \Log::error('Product delete failed: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to delete product',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

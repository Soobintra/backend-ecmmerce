<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBrandRequest;
use App\Http\Requests\UpdateBrandRequest;
use App\Models\Brand;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    /**
     * Display a listing of the brands.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 10;

        $query = Brand::query();

        // 🔍 Optional Search
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('symbol', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('tage', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        // 📦 Paginate and return
        $brands = $query->orderBy('name')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json([
            'data' => $brands->items(),
            'meta' => [
                'currentPage' => $brands->currentPage(),
                'perPage' => $brands->perPage(),
                'total' => $brands->total(),
                'lastPage' => $brands->lastPage(),
            ],
        ], 200);
    }

    /**
     * Store a newly created brand.
     */
    public function store(StoreBrandRequest $request)
    {
        $brand = Brand::create($request->validated());
        return response()->json(['data' => $brand], 201);
    }

    /**
     * Display the specified brand.
     */
    public function show(Brand $brand)
    {
        return response()->json(['data' => $brand]);
    }

    /**
     * Update the specified brand.
     */
    public function update(UpdateBrandRequest $request, Brand $brand)
    {
        $brand->update($request->validated());
        return response()->json(['data' => $brand]);
    }

    /**
     * Remove the specified brand.
     */
    public function destroy(Brand $brand)
    {
        $brand->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }
}

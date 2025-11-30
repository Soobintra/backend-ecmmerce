<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;

class ClientBrandController extends Controller
{
    /**
     * 🧾 Get all brands (public endpoint)
     */
    public function index()
    {
        try {
            $brands = Brand::select('id', 'name', 'symbol', 'description', 'tage', 'location')
                ->orderBy('name', 'asc')
                ->get();

            return response()->json([
                'status' => true,
                'brands' => $brands,
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Brand fetch error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch brands',
            ], 500);
        }
    }

    /**
     * 🧾 Get brand detail by ID
     */
    public function show($id)
    {
        try {
            $brand = Brand::select('id', 'name', 'symbol', 'description', 'tage', 'location')
                ->findOrFail($id);

            return response()->json([
                'status' => true,
                'brand' => $brand,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Brand not found',
            ], 404);
        }
    }
}

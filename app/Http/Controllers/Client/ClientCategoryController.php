<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;

class ClientCategoryController extends Controller
{
    /**
     * 🧾 Get all active categories
     */
    public function index()
    {
        try {
            $categories = Category::select('id', 'name', 'description', 'created_at', 'updated_at')
                ->orderBy('name', 'asc')
                ->get();

            return response()->json([
                'status' => true,
                'categories' => $categories,
            ], 200);
        } catch (Exception $e) {
            Log::error('Error fetching categories: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch categories',
            ], 500);
        }
    }

    /**
     * 🧾 Get a single category by ID
     */
    public function show($id)
    {
        try {
            $category = Category::select('id', 'name', 'description', 'created_at', 'updated_at')
                ->find($id);

            if (!$category) {
                return response()->json([
                    'status' => false,
                    'message' => 'Category not found',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'category' => $category,
            ], 200);
        } catch (Exception $e) {
            Log::error('Error fetching category detail: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch category detail',
            ], 500);
        }
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    /**
     * GET /api/promotions?q=&active=&page=&per_page=
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $perPage = max(1, min((int) $request->query('per_page', 10), 100));
        $active = $request->has('active')
            ? filter_var($request->query('active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : null;

        $query = Promotion::query()
            ->with('product:id,name,sku')
            ->orderByDesc('id');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhereHas('product', function ($p) use ($q) {
                        $p->where('name', 'like', "%{$q}%")
                          ->orWhere('sku', 'like', "%{$q}%");
                    });
            });
        }

        if ($active !== null) {
            $query->where('active', $active);
        }

        $promotions = $query->paginate($perPage);

        return response()->json([
            'data' => $promotions->items(),
            'meta' => [
                'current_page' => $promotions->currentPage(),
                'per_page'     => $promotions->perPage(),
                'total'        => $promotions->total(),
                'last_page'    => $promotions->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/promotions
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id'  => ['required', 'exists:products,id'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discount'    => ['required', 'numeric', 'between:0,100'],
            'valid_until' => ['nullable', 'date'],
            'active'      => ['sometimes', 'boolean'],
        ]);

        $promotion = Promotion::create($validated)->load('product:id,name,sku');

        return response()->json(['data' => $promotion], 201);
    }

    /**
     * GET /api/promotions/{promotion}
     */
    public function show(Promotion $promotion)
    {
        return response()->json(['data' => $promotion->load('product:id,name,sku')]);
    }

    /**
     * PUT /api/promotions/{promotion}
     */
    public function update(Request $request, Promotion $promotion)
    {
        $validated = $request->validate([
            'product_id'  => ['required', 'exists:products,id'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discount'    => ['required', 'numeric', 'between:0,100'],
            'valid_until' => ['nullable', 'date'],
            'active'      => ['sometimes', 'boolean'],
        ]);

        $promotion->update($validated);

        return response()->json(['data' => $promotion->load('product:id,name,sku')]);
    }

    /**
     * DELETE /api/promotions/{promotion}
     */
    public function destroy(Promotion $promotion)
    {
        $promotion->delete();
        return response()->json([], 204);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierStoreRequest;
use App\Http\Requests\SupplierUpdateRequest;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    // ✅ GET /api/suppliers?q=&page=&per_page=
    public function index(Request $request)
    {
        $perPage = (int) $request->integer('per_page', 10);
        $q = trim((string) $request->get('q', ''));

        $query = Supplier::query();

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('code', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $suppliers = $query->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => $suppliers->items(),
            'meta' => [
                'current_page' => $suppliers->currentPage(),
                'per_page'     => $suppliers->perPage(),
                'total'        => $suppliers->total(),
                'last_page'    => $suppliers->lastPage(),
            ],
        ]);
    }

    // ✅ GET /api/suppliers/{supplier}
    public function show(Supplier $supplier)
    {
        return response()->json([
            'data' => $supplier,
        ]);
    }

    // ✅ POST /api/suppliers
    public function store(SupplierStoreRequest $request)
    {
        $supplier = Supplier::create($request->validated())->refresh();

        return response()->json([
            'data' => $supplier,
        ], 201);
    }

    // ✅ PUT /api/suppliers/{supplier}
    public function update(SupplierUpdateRequest $request, Supplier $supplier)
    {
        $supplier->update($request->validated());
        return response()->json([
            'data' => $supplier->refresh(),
        ]);
    }

    // ✅ DELETE /api/suppliers/{supplier}
    public function destroy(Supplier $supplier)
    {
        $supplier->delete();
        return response()->json([], 204);
    }
}

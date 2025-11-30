<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supply;
use App\Models\SupplyItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplyController extends Controller
{
    /**
     * GET /api/supplies?q=&page=&per_page=
     * Filters by invoice_id or supplier name/code
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $perPage = max((int) $request->get('per_page', 10), 1);

        $query = Supply::query()
            ->with([
                'supplier:id,name,code',
                'items' => fn($q) => $q->with('product:id,name,sku'),
            ])
            ->when($q, function ($builder) use ($q) {
                $builder->where('invoice_id', 'like', "%{$q}%")
                    ->orWhereHas('supplier', function ($sub) use ($q) {
                        $sub->where('name', 'like', "%{$q}%")
                            ->orWhere('code', 'like', "%{$q}%");
                    });
            })
            ->orderByDesc('id');

        $supplies = $query->paginate($perPage);

        return response()->json([
            'data' => $supplies->items(),
            'meta' => [
                'current_page' => $supplies->currentPage(),
                'per_page'     => $supplies->perPage(),
                'total'        => $supplies->total(),
                'last_page'    => $supplies->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/supplies/{supply}
     */
    public function show(Supply $supply)
    {
        $supply->load(['supplier:id,name,code', 'items.product:id,name,sku']);
        return response()->json(['data' => $supply]);
    }

    /**
     * POST /api/supplies
     * Example payload:
     * {
     *   "supplier_id": 1,
     *   "invoice_id": "INV-2025-001",
     *   "invoice_date": "2025-09-05",
     *   "items": [
     *     {"product_id": 3, "supply_quantity": 10, "unit_price": 5.75, "expire_date": "2026-03-01"},
     *     {"product_id": 7, "supply_quantity": 2,  "unit_price": 120.00}
     *   ]
     * }
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id'               => ['required', 'exists:suppliers,id'],
            'invoice_id'                => ['required', 'string', 'max:100', 'unique:supplies,invoice_id'],
            'invoice_date'              => ['required', 'date'],

            'items'                     => ['required', 'array', 'min:1'],
            'items.*.product_id'        => ['required', 'exists:products,id'],
            'items.*.supply_quantity'   => ['required', 'integer', 'min:1'],
            'items.*.unit_price'        => ['required', 'numeric', 'min:0'],
            'items.*.expire_date'       => ['nullable', 'date'],
        ]);

        $supply = DB::transaction(function () use ($validated) {
            $supply = Supply::create([
                'supplier_id'  => $validated['supplier_id'],
                'invoice_id'   => $validated['invoice_id'],
                'invoice_date' => $validated['invoice_date'],
                'total_amount' => 0,
            ]);

            $total = 0;
            foreach ($validated['items'] as $row) {
                $lineTotal = (float) $row['unit_price'] * (int) $row['supply_quantity'];

                SupplyItem::create([
                    'supply_id'       => $supply->id,
                    'product_id'      => $row['product_id'],
                    'supply_quantity' => $row['supply_quantity'],
                    'unit_price'      => $row['unit_price'],
                    'expire_date'     => $row['expire_date'] ?? null,
                    'line_total'      => $lineTotal,
                ]);

                $total += $lineTotal;

                // ✅ Optional: Update product stock live
                // Product::whereKey($row['product_id'])->increment('stock', $row['supply_quantity']);
            }

            $supply->update(['total_amount' => $total]);

            return $supply->fresh(['supplier:id,name,code', 'items.product:id,name,sku']);
        });

        return response()->json(['data' => $supply], 201);
    }

    /**
     * PUT /api/supplies/{supply}
     * Same payload as store(); replaces all items.
     */
    public function update(Request $request, Supply $supply)
    {
        $validated = $request->validate([
            'supplier_id'               => ['required', 'exists:suppliers,id'],
            'invoice_id'                => [
                'required', 'string', 'max:100',
                Rule::unique('supplies', 'invoice_id')->ignore($supply->id),
            ],
            'invoice_date'              => ['required', 'date'],

            'items'                     => ['required', 'array', 'min:1'],
            'items.*.product_id'        => ['required', 'exists:products,id'],
            'items.*.supply_quantity'   => ['required', 'integer', 'min:1'],
            'items.*.unit_price'        => ['required', 'numeric', 'min:0'],
            'items.*.expire_date'       => ['nullable', 'date'],
        ]);

        $supply = DB::transaction(function () use ($validated, $supply) {
            // (Optional) If stock tracked, rollback old items first
            // foreach ($supply->items as $old) {
            //     Product::whereKey($old->product_id)->decrement('stock', $old->supply_quantity);
            // }

            $supply->update([
                'supplier_id'  => $validated['supplier_id'],
                'invoice_id'   => $validated['invoice_id'],
                'invoice_date' => $validated['invoice_date'],
            ]);

            $supply->items()->delete(); // replace all items
            $total = 0;

            foreach ($validated['items'] as $row) {
                $lineTotal = (float) $row['unit_price'] * (int) $row['supply_quantity'];

                $supply->items()->create([
                    'product_id'      => $row['product_id'],
                    'supply_quantity' => $row['supply_quantity'],
                    'unit_price'      => $row['unit_price'],
                    'expire_date'     => $row['expire_date'] ?? null,
                    'line_total'      => $lineTotal,
                ]);

                $total += $lineTotal;

                // ✅ Optional: increment new quantities
                // Product::whereKey($row['product_id'])->increment('stock', $row['supply_quantity']);
            }

            $supply->update(['total_amount' => $total]);

            return $supply->fresh(['supplier:id,name,code', 'items.product:id,name,sku']);
        });

        return response()->json(['data' => $supply]);
    }

    /**
     * DELETE /api/supplies/{supply}
     */
    public function destroy(Supply $supply)
    {
        DB::transaction(function () use ($supply) {
            // (Optional) rollback product stock
            // foreach ($supply->items as $it) {
            //     Product::whereKey($it->product_id)->decrement('stock', $it->supply_quantity);
            // }

            $supply->items()->delete();
            $supply->delete();
        });

        return response()->json([], 204);
    }
}

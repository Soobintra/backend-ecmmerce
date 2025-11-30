<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupplyItem;
use App\Models\Supply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplyItemController extends Controller
{
    /**
     * GET /api/supply-items?q=&page=&per_page=&supply_id=&product_id=
     */
    public function index(Request $request)
    {
        $perPage   = max(1, (int) $request->integer('per_page', 10));
        $q         = trim((string) $request->get('q', ''));
        $supplyId  = $request->integer('supply_id');
        $productId = $request->integer('product_id');

        $query = SupplyItem::query()
            ->with([
                'product:id,name,sku',
                'supply:id,invoice_id,invoice_date,supplier_id',
                'supply.supplier:id,name',
            ])
            ->when($supplyId, fn($q) => $q->where('supply_id', $supplyId))
            ->when($productId, fn($q) => $q->where('product_id', $productId))
            ->when($q, function ($builder) use ($q) {
                $builder->where(function ($w) use ($q) {
                    $w->whereHas('product', function ($p) use ($q) {
                        $p->where('name', 'like', "%{$q}%")
                          ->orWhere('sku', 'like', "%{$q}%");
                    })->orWhereHas('supply', function ($s) use ($q) {
                        $s->where('invoice_id', 'like', "%{$q}%");
                    });
                });
            })
            ->orderByDesc('id');

        $items = $query->paginate($perPage);

        return response()->json([
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'per_page'     => $items->perPage(),
                'total'        => $items->total(),
                'last_page'    => $items->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/supply-items/{item}
     */
    public function show(SupplyItem $supplyItem)
    {
        $supplyItem->load([
            'product:id,name,sku',
            'supply:id,invoice_id,invoice_date,supplier_id',
            'supply.supplier:id,name',
        ]);

        return response()->json(['data' => $supplyItem]);
    }

    /**
     * POST /api/supply-items
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'supply_id'       => ['required', 'exists:supplies,id'],
            'product_id'      => ['required', 'exists:products,id'],
            'supply_quantity' => ['required', 'integer', 'min:1'],
            'unit_price'      => ['required', 'numeric', 'min:0'],
            'expire_date'     => ['nullable', 'date'],
        ]);

        $validated['line_total'] =
            (float) $validated['supply_quantity'] * (float) $validated['unit_price'];

        $item = DB::transaction(function () use ($validated) {
            $item = SupplyItem::create($validated);

            // 🔁 update parent total
            $this->recalculateSupplyTotal($validated['supply_id']);

            return $item->load([
                'product:id,name,sku',
                'supply:id,invoice_id,invoice_date,supplier_id',
                'supply.supplier:id,name',
            ]);
        });

        return response()->json(['data' => $item], 201);
    }

    /**
     * PUT /api/supply-items/{item}
     */
    public function update(Request $request, SupplyItem $supplyItem)
    {
        $validated = $request->validate([
            'supply_id'       => ['sometimes', 'required', 'exists:supplies,id'],
            'product_id'      => ['sometimes', 'required', 'exists:products,id'],
            'supply_quantity' => ['sometimes', 'required', 'integer', 'min:1'],
            'unit_price'      => ['sometimes', 'required', 'numeric', 'min:0'],
            'expire_date'     => ['nullable', 'date'],
        ]);

        $qty = $validated['supply_quantity'] ?? $supplyItem->supply_quantity;
        $price = $validated['unit_price'] ?? $supplyItem->unit_price;
        $validated['line_total'] = (float) $qty * (float) $price;

        $item = DB::transaction(function () use ($supplyItem, $validated) {
            $supplyItem->update($validated);
            $supplyItem->refresh();

            $this->recalculateSupplyTotal($supplyItem->supply_id);

            return $supplyItem->load([
                'product:id,name,sku',
                'supply:id,invoice_id,invoice_date,supplier_id',
                'supply.supplier:id,name',
            ]);
        });

        return response()->json(['data' => $item]);
    }

    /**
     * DELETE /api/supply-items/{item}
     */
    public function destroy(SupplyItem $supplyItem)
    {
        DB::transaction(function () use ($supplyItem) {
            $supplyId = $supplyItem->supply_id;
            $supplyItem->delete();
            $this->recalculateSupplyTotal($supplyId);
        });

        return response()->json([], 204);
    }

    /**
     * 🔄 Helper: Recalculate total_amount on parent supply
     */
    private function recalculateSupplyTotal(int $supplyId)
    {
        $total = SupplyItem::where('supply_id', $supplyId)->sum('line_total');
        Supply::where('id', $supplyId)->update(['total_amount' => $total]);
    }
}

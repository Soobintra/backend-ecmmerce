<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockStoreRequest;
use App\Http\Requests\StockUpdateRequest;
use App\Models\Stock;
use App\Models\Product;
use App\Models\SupplyItem;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    /* ============================================================
       📦 LIST STOCKS — used by React Inventory.jsx
       ============================================================ */
    public function index(Request $req)
    {
        $q = trim((string)$req->query('q', ''));
        $from = $req->query('from') ? Carbon::parse($req->query('from'))->startOfDay() : null;
        $to   = $req->query('to') ? Carbon::parse($req->query('to'))->endOfDay() : null;

        $perPage = (int) $req->query('per_page', 10);
        $page = (int) $req->query('page', 1);

        $query = Stock::query()
            ->with(['product:id,name,sku'])
            ->when($q, function ($qBuilder) use ($q) {
                $qBuilder->whereHas('product', function ($p) use ($q) {
                    $p->where('name', 'like', "%{$q}%")
                      ->orWhere('sku', 'like', "%{$q}%")
                      ->orWhere('id', $q);
                })->orWhere('notes', 'like', "%{$q}%");
            })
            ->when($from, fn($b) => $b->whereDate('received_date', '>=', $from))
            ->when($to, fn($b) => $b->whereDate('received_date', '<=', $to))
            ->orderByDesc('received_date');

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        // Normalize response
        $data = $paginator->getCollection()->map(function ($s) {
            return [
                'id'            => $s->id,
                'product_id'    => $s->product_id,
                'product_name'  => optional($s->product)->name,
                'product_sku'   => optional($s->product)->sku,
                'quantity'      => (float) $s->quantity,
                'price_in'      => (float) $s->price_in,
                'received_date' => $s->received_date ? Carbon::parse($s->received_date)->toDateString() : null,
                'notes'         => $s->notes,
                'created_at'    => optional($s->created_at)->toDateTimeString(),
                'updated_at'    => optional($s->updated_at)->toDateTimeString(),
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /* ============================================================
       📊 STOCK SUMMARY REPORT — /api/stock-report
       ============================================================ */
    public function report(Request $req)
    {
        $from = $req->query('from') ? Carbon::parse($req->query('from'))->startOfDay() : null;
        $to   = $req->query('to') ? Carbon::parse($req->query('to'))->endOfDay() : null;
        $q    = trim((string)$req->query('q', ''));
        $cat  = $req->query('category');

        $perPage = (int) $req->query('per_page', 10);
        $page    = (int) $req->query('page', 1);

        $productsQ = Product::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->when($q, fn($b) => $b->where(function ($x) use ($q) {
                $x->where('name', 'like', "%{$q}%")
                  ->orWhere('sku', 'like', "%{$q}%")
                  ->orWhere('id', $q);
            }))
            ->when($cat, fn($b) => $b->whereHas('category', fn($c) => $c->where('name', $cat)))
            ->orderBy('name');

        $paginator = $productsQ->paginate($perPage, ['*'], 'page', $page);
        $products = $paginator->items();
        $productIds = collect($products)->pluck('id')->all();

        if (!$productIds) {
            return response()->json([
                'data' => [],
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page'     => $paginator->perPage(),
                    'total'        => $paginator->total(),
                ],
            ]);
        }

        $stocks = Stock::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('AVG(price_in) as avg_price'))
            ->when($from, fn($b) => $b->whereDate('received_date', '>=', $from))
            ->when($to, fn($b) => $b->whereDate('received_date', '<=', $to))
            ->whereIn('product_id', $productIds)
            ->groupBy('product_id')
            ->get()->keyBy('product_id');

        $data = collect($products)->map(function ($p) use ($stocks) {
            $s = $stocks->get($p->id);
            $qty = (float) ($s->total_qty ?? 0);
            $price = (float) ($s->avg_price ?? 0);
            return [
                'product_id'   => $p->id,
                'sku'          => $p->sku,
                'name'         => $p->name,
                'category'     => optional($p->category)->name,
                'brand'         => optional($p->brand)->name,
                'quantity'     => $qty,
                'price_in'     => $price,
                'total_value'  => round($qty * $price, 2),
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /* ============================================================
       📈 STOCK DIFFERENCE REPORT — /api/reports/stock-diff
       ============================================================ */
    public function difference(Request $req)
    {
        $from  = $req->query('from') ? Carbon::parse($req->query('from'))->startOfDay() : null;
        $to    = $req->query('to') ? Carbon::parse($req->query('to'))->endOfDay() : null;
        $q     = trim((string)$req->query('q', ''));
        $asOf  = $to ?: now();

        $perPage = (int) $req->query('per_page', 10);
        $page    = (int) $req->query('page', 1);

        $productsQ = Product::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->when($q, fn($b) => $b->where(function ($x) use ($q) {
                $x->where('name', 'like', "%{$q}%")
                  ->orWhere('sku', 'like', "%{$q}%")
                  ->orWhere('id', $q);
            }))
            ->orderBy('name');

        $paginator = $productsQ->paginate($perPage, ['*'], 'page', $page);
        $products = $paginator->items();
        $productIds = collect($products)->pluck('id')->all();

        if (!$productIds) {
            return response()->json(['data' => [], 'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ]]);
        }

        $inventoryOnHand = Stock::query()
            ->select('product_id', DB::raw('SUM(quantity) as qty'), DB::raw('MAX(received_date) as last_recv'))
            ->when($asOf, fn($b) => $b->where('received_date', '<=', $asOf))
            ->whereIn('product_id', $productIds)
            ->groupBy('product_id')
            ->get()->keyBy('product_id');

        $rows = collect($products)->map(function ($p) use ($inventoryOnHand) {
            $pid = $p->id;
            $inv = $inventoryOnHand->get($pid);
            return [
                'product_id'      => $pid,
                'sku'             => $p->sku,
                'name'            => $p->name,
                'category'        => optional($p->category)->name,
                'brand'            => optional($p->brand)->name,
                'inventoryQty'    => (int)($inv->qty ?? 0),
                'lastReceivedAt'  => optional($inv->last_recv) ? Carbon::parse($inv->last_recv)->toDateString() : null,
            ];
        })->values();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /* ============================================================
       📘 SHOW STOCK
       ============================================================ */
    public function show(Stock $stock)
    {
        $stock->load('product');
        return response()->json(['data' => $stock]);
    }

    /* ============================================================
       ➕ CREATE STOCK
       ============================================================ */
    public function store(StockStoreRequest $request)
    {
        $stock = Stock::create($request->validated());
        $stock->load('product');
        return response()->json(['data' => $stock], 201);
    }

    /* ============================================================
       ✏️ UPDATE STOCK
       ============================================================ */
    public function update(StockUpdateRequest $request, Stock $stock)
    {
        $stock->update($request->validated());
        $stock->load('product');
        return response()->json(['data' => $stock]);
    }

    /* ============================================================
       ❌ DELETE STOCK
       ============================================================ */
    public function destroy(Stock $stock)
    {
        $stock->delete();
        return response()->json([], 204);
    }
}

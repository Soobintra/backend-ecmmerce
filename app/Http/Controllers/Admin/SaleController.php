<?php

// app/Http/Controllers/SaleController.php
namespace App\Http\Controllers\Admin;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Stock;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
class SaleController extends Controller
{
    // GET /api/sales?q=&page=&per_page=
    public function index(Request $request)
    {
        $perPage = (int) $request->integer('per_page', 20);
        $q = trim((string) $request->get('q', ''));

        $query = Sale::query()->withCount('items')->orderByDesc('id');

        if ($q !== '') {
            $query->where(function($w) use ($q) {
                $w->where('payment_method', 'like', "%{$q}%")
                  ->orWhere('id', $q);
            });
        }

        $sales = $query->paginate($perPage);

        return response()->json([
            'data' => $sales->items(),
            'meta' => [
                'current_page' => $sales->currentPage(),
                'per_page'     => $sales->perPage(),
                'total'        => $sales->total(),
                'last_page'    => $sales->lastPage(),
            ],
        ]);
    }

    // GET /api/sales/{sale}
    public function show(Sale $sale)
    {
        $sale->load(['items.product']);
        return response()->json(['data' => $sale]);
    }

    // POST /api/sales
    public function store(Request $request)
    {
        $data = $request->validate([
            'sale_date'       => ['required', 'date'],           // e.g. 2025-09-03T10:00:00Z
            'payment_method'  => ['required', 'string', 'max:50'],
            'items'           => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $userId = optional($request->user())->id;

        return DB::transaction(function () use ($data, $userId) {
            // 1) Check stock for all items first
            foreach ($data['items'] as $line) {
                $available = Stock::where('product_id', $line['product_id'])
                    ->sum('quantity');
                if ($available < $line['quantity']) {
                    abort(422, "Insufficient stock for product ID {$line['product_id']}. Available: {$available}");
                }
            }

            // 2) Create sale header (total 0 for now)
            $sale = Sale::create([
                'user_id'        => $userId,
                'sale_date'      => $data['sale_date'],
                'payment_method' => $data['payment_method'],
                'total_amount'   => 0,
            ]);

            $grand = 0;

            // 3) Create items + consume stock FIFO
            foreach ($data['items'] as $line) {
                $qty = (int) $line['quantity'];
                $price = (float) $line['unit_price'];
                $grand += $qty * $price;

                $item = SaleItem::create([
                    'sale_id'    => $sale->id,
                    'product_id' => $line['product_id'],
                    'quantity'   => $qty,
                    'unit_price' => $price,
                ]);

                $this->consumeStockFIFO($line['product_id'], $qty);
            }

            // 4) Update total
            $sale->update(['total_amount' => $grand]);

            $sale->load(['items.product']);

            return response()->json(['data' => $sale], 201);
        });
    }

    /**
     * Decrement stock from oldest received first.
     * Throws 422 if not enough stock.
     */
    protected function consumeStockFIFO(int $productId, int $qtyNeeded): void
    {
        if ($qtyNeeded <= 0) return;

        // lock rows so concurrent sales don't race
        $batches = Stock::where('product_id', $productId)
            ->where('quantity', '>', 0)
            ->orderBy('received_date') // oldest first
            ->lockForUpdate()
            ->get();

        $left = $qtyNeeded;

        foreach ($batches as $batch) {
            if ($left <= 0) break;

            $take = min($batch->quantity, $left);
            $batch->quantity -= $take;
            $batch->save();

            $left -= $take;
        }

        if ($left > 0) {
            // rollback by throwing
            abort(422, "Insufficient stock for product ID {$productId}. Short by {$left}.");
        }
    }
}


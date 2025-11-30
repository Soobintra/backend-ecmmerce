<?php
// app/Http/Controllers/Admin/BatchController.php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBatchRequest;
use App\Http\Requests\UpdateBatchRequest;
use App\Models\Batch;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BatchController extends Controller
{
    // GET /api/batches?q=&category_id=&status=&within=&from=&to=&page=&per_page=
    public function index(Request $request)
    {
        $q          = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $status     = $request->query('status'); // 'Expired' | 'Expiring Soon' | 'OK' | 'Quarantined' | 'Discarded'
        $within     = (int) $request->query('within', 0); // days
        $from       = $request->query('from'); // exp_date >= from
        $to         = $request->query('to');   // exp_date <= to
        $perPage    = (int) $request->query('per_page', 10);
        $perPage    = $perPage > 0 && $perPage <= 100 ? $perPage : 10;

        $query = Batch::query()
            ->with([
                'product:id,name,sku,category_id,brand_id',
                'product.category:id,name',
                'product.brand:id,name,symbol',
            ]);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('batch_no','like',"%{$q}%")
                    ->orWhere('location','like',"%{$q}%")
                    ->orWhere('notes','like',"%{$q}%");
            })
            ->orWhereHas('product', function ($p) use ($q) {
                $p->where('name','like',"%{$q}%")
                  ->orWhere('sku','like',"%{$q}%");
            });
        }

        if ($categoryId) {
            $query->whereHas('product', fn($p) => $p->where('category_id', $categoryId));
        }

        if ($from) { $query->whereDate('exp_date','>=',$from); }
        if ($to)   { $query->whereDate('exp_date','<=',$to); }

        // Only pre-filter override statuses at SQL level
        if ($status === 'Quarantined') {
            $query->where('status_override','Quarantined');
        } elseif ($status === 'Discarded') {
            $query->where('status_override','Discarded');
        } elseif (in_array($status, ['Expired','Expiring Soon','OK'], true)) {
            // we'll filter these in-memory after pagination if necessary
        }

        $batches = $query->orderBy('exp_date')->paginate($perPage)->appends($request->query());

        // map/enrich rows (days_left + derived status)
        $today = Carbon::now()->startOfDay();
        $items = collect($batches->items())->map(function (Batch $b) use ($today, $status, $within) {
            $exp = $b->exp_date ? Carbon::parse($b->exp_date)->startOfDay() : null;
            $daysLeft = $exp ? $today->diffInDays($exp, false) : null;

            $derived = null;
            if ($b->status_override) {
                $derived = $b->status_override; // Quarantined / Discarded
            } else {
                if ($exp) {
                    if ($daysLeft < 0) $derived = 'Expired';
                    elseif ($daysLeft <= 7) $derived = 'Expiring Soon';
                    else $derived = 'OK';
                } else {
                    $derived = 'OK';
                }
            }

            // client wants within filter: apply here if requested
            if ($within > 0 && $derived !== 'Quarantined' && $derived !== 'Discarded') {
                if (!is_int($daysLeft) || $daysLeft < 0 || $daysLeft > $within) {
                    // mark for removal
                    $b->setAttribute('_filtered_out_within', true);
                }
            }

            return [
                'id'        => $b->id,
                'productId' => $b->product_id,
                'sku'       => $b->product?->sku,
                'name'      => $b->product?->name,
                'category'  => $b->product?->category?->name,
                'brand'      => $b->product?->brand?->symbol,
                'batchNo'   => $b->batch_no,
                'mfgDate'   => optional($b->mfg_date)->toDateString(),
                'expDate'   => optional($b->exp_date)->toDateString(),
                'qty'       => $b->qty,
                'location'  => $b->location,
                'notes'     => $b->notes,
                'status'    => $derived,
                'daysLeft'  => $daysLeft,
            ];
        });

        // in-memory status filter and within filter
        $items = $items->filter(function ($row, $idx) use ($status) {
            if ($status && !in_array($status, ['Quarantined','Discarded'], true)) {
                return $row['status'] === $status;
            }
            return true;
        })->values();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $batches->currentPage(),
                'per_page'     => $batches->perPage(),
                'total'        => $batches->total(), // note: before in-memory filter; acceptable for basic UI
                'last_page'    => $batches->lastPage(),
            ],
        ]);
    }

    public function show(Batch $batch)
    {
        $batch->load(['product:id,name,sku,category_id,brand_id','product.category:id,name','product.brand:id,name,symbol']);
        return response()->json(['data' => $batch]);
    }

    public function store(StoreBatchRequest $request)
    {
        $batch = Batch::create($request->validated());
        $batch->load(['product:id,name,sku,category_id,brand_id','product.category:id,name','product.brand:id,name,symbol']);
        return response()->json(['data' => $batch], 201);
    }

    public function update(UpdateBatchRequest $request, Batch $batch)
    {
        $batch->update($request->validated());
        $batch->load(['product:id,name,sku,category_id,brand_id','product.category:id,name','product.brand:id,name,symbol']);
        return response()->json(['data' => $batch]);
    }

    // PUT /api/batches/{batch}/expiry  { exp_date: 'YYYY-MM-DD' }
    public function updateExpiry(Batch $batch, Request $request)
    {
        $request->validate(['exp_date' => ['required','date']]);
        $batch->update(['exp_date' => $request->exp_date]);
        return response()->json(['message' => 'Updated', 'data' => $batch->fresh()]);
    }

    // POST /api/batches/{batch}/discard  { qty: 5 }
    public function discard(Batch $batch, Request $request)
    {
        $data = $request->validate(['qty' => ['required','integer','min:1']]);
        $newQty = max(0, $batch->qty - $data['qty']);
        $batch->update(['qty' => $newQty]);
        return response()->json(['message' => 'Discarded', 'data' => $batch->fresh()]);
    }

    // PUT /api/batches/{batch}/status  { status_override: 'Quarantined' | 'Discarded' | null }
    public function setStatus(Batch $batch, Request $request)
    {
        $request->validate(['status_override' => ['nullable', 'in:Quarantined,Discarded']]);
        $batch->update(['status_override' => $request->status_override]);
        return response()->json(['message' => 'Status updated', 'data' => $batch->fresh()]);
    }
}

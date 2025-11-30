<?php


namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductExpiryController extends Controller
{
   public function index(Request $request)
    {
        $within = (int) ($request->input('within', 30)); // Default 30 days
        $today = now()->startOfDay();

        $query = Product::query()
            ->select(['id', 'name', 'size', 'type', 'color', 'tage', 'price', 'exp_date', 'active', 'image', 'description'])
            ->whereNotNull('exp_date')
            ->orderBy('exp_date', 'asc');

        // Expiry filters
        $status = $request->input('status'); // expired | expiring | ok
        if ($status === 'expired') {
            $query->whereDate('exp_date', '<', $today);
        } elseif ($status === 'expiring') {
            $query->whereBetween('exp_date', [$today, $today->clone()->addDays($within)]);
        } else {
            $query->whereDate('exp_date', '<=', $today->clone()->addDays($within));
        }

        $products = $query->paginate($request->input('perPage', 10));

        // Add computed fields
        $data = $products->getCollection()->map(function ($p) use ($today) {
            $daysLeft = $p->exp_date
                ? now()->diffInDays($p->exp_date, false)
                : null;

            return [
                'id' => $p->id,
                'name' => $p->name,
                'size' => $p->size,
                'type' => $p->type,
                'color' => $p->color,
                'tage' => $p->tage,
                'price' => $p->price,
                'exp_date' => $p->exp_date,
                'days_left' => $daysLeft,
                'status' => $daysLeft === null
                    ? 'Unknown'
                    : ($daysLeft < 0
                        ? 'Expired'
                        : ($daysLeft <= 7 ? 'Expiring Soon' : 'OK')),
                'active' => $p->active,
                'image' => $p->image ? asset($p->image) : null,
                'description' => $p->description,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data,
            'meta' => [
                'total' => $products->total(),
                'page' => $products->currentPage(),
                'perPage' => $products->perPage(),
            ],
        ]);
    }
}


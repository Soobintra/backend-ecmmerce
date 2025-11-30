<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        // Simple validation example (adapt to your data model)
        $data = $request->validate([
            'items'       => ['required','array','min:1'],
            'items.*.id'  => ['required'],
            'items.*.qty' => ['required','integer','min:1'],
            'total'       => ['required','numeric','min:0'],
        ]);

        $user = auth('api')->user();

        // TODO: persist order / sale. For now we just stub a response.
        return response()->json([
            'message'   => 'Checkout accepted',
            'by'        => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role],
            'payload'   => $data,
            'order_id'  => 'TEMP-'.uniqid(),
            'ok'        => true,
        ], 201);
    }
}


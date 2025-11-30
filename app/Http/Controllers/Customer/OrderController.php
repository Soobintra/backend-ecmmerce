<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;

class OrderController extends Controller
{
    public function index()
    {
        $user = auth('api')->user();

        // TODO: load orders from DB for $user->id.
        // For now, return a stubbed list.
        return response()->json([
            'user'   => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role],
            'orders' => [
                ['id' => 'EX-1001', 'status' => 'paid', 'total' => 19.50],
                ['id' => 'EX-1002', 'status' => 'shipped', 'total' => 42.00],
            ],
            'ok' => true,
        ]);
    }
}

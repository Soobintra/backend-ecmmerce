<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function show()
    {
        $user = auth('api')->user();

        return response()->json([
            'message' => 'Welcome, admin!',
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'role'  => $user->role,
            ],
            'ok' => true,
        ]);
    }
}


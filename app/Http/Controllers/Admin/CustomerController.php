<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Controller;

class CustomerController extends Controller
{
    // GET /api/customers?q=&page=&per_page=
    public function index(Request $request)
    {
        $q = trim($request->query('q', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 10;

        $query = User::where('role', 'customer');

        if ($q !== '') {
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'like', "%$q%")
                    ->orWhere('email', 'like', "%$q%")
                    ->orWhere('phone', 'like', "%$q%")
                    ->orWhere('address', 'like', "%$q%");
            });
        }

        $customers = $query->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => $customers->items(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'per_page'     => $customers->perPage(),
                'total'        => $customers->total(),
                'last_page'    => $customers->lastPage(),
            ],
        ]);
    }

    // POST /api/customers
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|max:255|unique:users,email',
            'phone'     => 'nullable|string|max:50',
            'address'   => 'nullable|string|max:255',
            'gender'    => 'nullable|in:male,female,other',
            'dob'       => 'nullable|date',
            'userlabel' => 'nullable|string|max:100',
            'password'  => 'required|string|min:6'
        ]);

        $validated['role'] = 'customer';
        $validated['password'] = Hash::make($validated['password']);

        $customer = User::create($validated);

        return response()->json(['data' => $customer], 201);
    }

    // GET /api/customers/{id}
    public function show($id)
    {
        $customer = User::where('role', 'customer')->findOrFail($id);
        return response()->json(['data' => $customer]);
    }

    // PUT /api/customers/{id}
    public function update(Request $request, $id)
    {
        $customer = User::where('role', 'customer')->findOrFail($id);

        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => ['required','email','max:255', Rule::unique('users','email')->ignore($customer->id)],
            'phone'     => 'nullable|string|max:50',
            'address'   => 'nullable|string|max:255',
            'gender'    => 'nullable|in:male,female,other',
            'dob'       => 'nullable|date',
            'userlabel' => 'nullable|string|max:100',
        ]);

        $customer->update($validated);

        return response()->json(['data' => $customer]);
    }

    // DELETE /api/customers/{id}
    public function destroy($id)
    {
        $customer = User::where('role', 'customer')->findOrFail($id);
        $customer->delete();

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator; // ✅ Must be present
use Tymon\JWTAuth\Facades\JWTAuth; // ✅ Ensure JWT facade imported
use Exception;

class AuthController extends Controller
{
    /**
     * Register new user
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'      => 'required|string|max:255',
            'email'     => 'required|string|email|max:255|unique:users,email',
            'password'  => 'required|string|min:6',
            'phone'     => 'nullable|string|max:20',
            'address'   => 'nullable|string|max:255',
            'gender'    => 'nullable|string|max:10',
            'dob'       => 'nullable|date',
        ]);

        if ($validator->fails()) {
            if ($validator->errors()->has('email')) {
                return response()->json([
                    'status'  => false,
                    'message' => 'This email is already registered. Please log in or use another email.',
                ], 409);
            }

            return response()->json([
                'status'  => false,
                'message' => 'Validation failed.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = new User();
            $user->name     = $request->name;
            $user->email    = $request->email;
            $user->password = Hash::make($request->password);
            $user->phone    = $request->phone;
            $user->address  = $request->address;
            $user->gender   = $request->gender;
            $user->dob      = $request->dob;
            $user->role     = 'customer';
            $user->save();

            return response()->json([
                'status'  => true,
                'message' => 'Registration successful!',
                'user'    => $user,
            ], 201);
        } catch (Exception $e) {
            \Log::error("Registration failed: " . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Server error during registration',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle user login (JWT)
     */
    public function login(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email'    => 'required|email',
                'password' => 'required|string|min:6',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Validation error',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $credentials = $request->only(['email', 'password']);

            if (!$token = Auth::guard('api')->attempt($credentials)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid credentials. Please check your email or password.',
                ], 401);
            }

            $user = Auth::guard('api')->user();
            return $this->respondWithToken($token, $user, 'Login successful');
        } catch (Exception $e) {
            \Log::error("Login failed: " . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Login failed',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Logout current user
     */
    public function logout()
    {
        try {
            Auth::guard('api')->logout();
            return response()->json([
                'status'  => true,
                'message' => 'Successfully logged out',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Logout failed',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get logged-in user profile
     */
    public function profile()
    {
        try {
            $user = Auth::guard('api')->user();

            return response()->json([
                'status' => true,
                'user'   => $user,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Failed to fetch profile',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Format JWT response
     */
    protected function respondWithToken($token, $user, $message = null)
    {
        return response()->json([
            'status'       => true,
            'message'      => $message ?? 'Success',
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => Auth::guard('api')->factory()->getTTL() * 60,
            'user'         => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ClientProfileController extends Controller
{
    /**
     * 🧍 Get the authenticated user profile
     */
    public function show()
    {
        try {
            $user = Auth::guard('api')->user();

            if (!$user) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            return response()->json([
                'status' => true,
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            Log::error("Profile fetch failed: " . $e->getMessage());
            return response()->json(['message' => 'Server error'], 500);
        }
    }

    /**
     * 📝 Update client profile
     */
  public function update(Request $request)
{
    try {
        $user = Auth::guard('api')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // ✅ Validate only fields that exist
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => "sometimes|required|email|unique:users,email,{$user->id}",
            'userlabel' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',

            // ✅ Password fields optional
            'old_password' => 'nullable|string|min:6',
            'new_password' => 'nullable|string|min:6',
            'confirm_password' => 'nullable|same:new_password'
        ]);

        // ✅ If user wants to update password
        if (!empty($validated['new_password'])) {

            if (empty($validated['old_password'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'Old password is required.'
                ], 400);
            }

            if (!Hash::check($validated['old_password'], $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Old password is incorrect.'
                ], 400);
            }

            $user->password = Hash::make($validated['new_password']);
        }

        // ✅ Update profile fields safely
        $user->name = $validated['name'] ?? $user->name;
        $user->email = $validated['email'] ?? $user->email;
        $user->userlabel = $validated['userlabel'] ?? $user->userlabel;
        $user->phone = $validated['phone'] ?? $user->phone;
        $user->address = $validated['address'] ?? $user->address;
        $user->gender = $validated['gender'] ?? $user->gender;
        $user->dob = $validated['dob'] ?? $user->dob;

        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully.',
            'user' => $user
        ]);

    } catch (\Exception $e) {
        Log::error('Profile update failed: ' . $e->getMessage());
        return response()->json(['message' => 'Failed to update profile'], 500);
    }
}


    /**
     * 🔐 Toggle Two-Factor Authentication
     */
    public function toggleTwoFA()
    {
        try {
            $user = Auth::guard('api')->user();

            if (!$user) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            $user->two_fa_enabled = !$user->two_fa_enabled;

            // Generate backup codes if enabling 2FA
            if ($user->two_fa_enabled) {
                $user->backup_codes = collect(range(1, 5))->map(function () {
                    return strtoupper(Str::random(10));
                })->toArray();
            } else {
                $user->backup_codes = null;
            }

            $user->save();

            return response()->json([
                'status' => true,
                'message' => $user->two_fa_enabled
                    ? 'Two-factor authentication enabled.'
                    : 'Two-factor authentication disabled.',
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            Log::error('Toggle 2FA failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to toggle 2FA'], 500);
        }
    }

    /**
     * ♻️ Regenerate backup codes
     */
    public function regenerateBackupCodes()
    {
        try {
            $user = Auth::guard('api')->user();

            if (!$user || !$user->two_fa_enabled) {
                return response()->json(['message' => '2FA not enabled'], 400);
            }

            $user->backup_codes = collect(range(1, 5))->map(function () {
                return strtoupper(Str::random(10));
            })->toArray();

            $user->save();

            return response()->json([
                'status' => true,
                'message' => 'Backup codes regenerated successfully.',
                'backup_codes' => $user->backup_codes,
            ]);
        } catch (\Exception $e) {
            Log::error('Backup code regeneration failed: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to regenerate backup codes'], 500);
        }
    }
}

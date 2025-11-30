<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class TwoFactorController extends Controller
{
    public function verifyTwoFactor(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string',
        ]);

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'status' => false,
                    'message' => 'User not found.',
                ], 404);
            }

            // 🧩 Normal OTP verification (e.g., from authenticator)
            if (method_exists($user, 'verifyOtp') && $user->verifyOtp($request->otp)) {
                return $this->successLogin($user);
            }

            // 🧩 Backup code verification
            $codes = is_array($user->backup_codes) ? $user->backup_codes : json_decode($user->backup_codes, true);

            if (is_array($codes) && in_array($request->otp, $codes)) {
                // Remove the used backup code
                $user->backup_codes = array_values(array_diff($codes, [$request->otp]));
                $user->save();

                Log::info("User {$user->email} used a backup code for 2FA login.");

                return $this->successLogin($user);
            }

            // ❌ Invalid OTP or backup code
            return response()->json([
                'status' => false,
                'message' => 'Invalid verification code.',
            ], 401);
        } catch (\Exception $e) {
            Log::error('2FA Verification Error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'An error occurred while verifying 2FA.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ✅ Centralized success login handler
     */
    private function successLogin($user)
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Two-factor authentication verified successfully.',
            'user' => $user,
            'token' => $token,
        ], 200);
    }
}

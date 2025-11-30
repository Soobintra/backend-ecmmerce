<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Models\EmailOtp;
use Carbon\Carbon;
use Exception;

class OtpController extends Controller
{
    /**
     * 📨 Send OTP to user email
     */
    public function requestOtp(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email'
            ]);

            $otp = rand(100000, 999999);
            $expiresAt = Carbon::now()->addMinutes(5);

            // 🔄 Create or update existing OTP record
            $otpRecord = EmailOtp::updateOrCreate(
                ['email' => $request->email],
                [
                    'otp' => $otp,
                    'expires_at' => $expiresAt,
                ]
            );

            // ✉️ Send Email
            Mail::raw("Your NPIC Café verification code is: $otp\n\nThis code will expire in 5 minutes.", function ($message) use ($request) {
                $message->to($request->email)
                        ->subject('NPIC Café Email Verification Code');
            });

            // ✅ Return ISO timestamp for frontend timer
            return response()->json([
                'message' => 'OTP sent successfully!',
                'expires_at' => $expiresAt->toIso8601String(), // ✅ Valid ISO format for JS
            ], 200);
        } catch (Exception $e) {
            \Log::error('OTP sending failed: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to send OTP',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ✅ Verify OTP
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required'
        ]);

        $record = EmailOtp::where('email', $request->email)->first();

        if (!$record) {
            return response()->json(['message' => 'No OTP found for this email.'], 404);
        }

        // ❌ Wrong code
        if ($record->otp !== $request->otp) {
            return response()->json(['message' => 'Invalid OTP.'], 400);
        }

        // ⏰ Expired code
        if (Carbon::now()->greaterThan($record->expires_at)) {
            $record->delete(); // cleanup expired record
            return response()->json(['message' => 'OTP expired. Please request a new one.'], 400);
        }

        // ✅ Success - OTP verified
        $record->delete();

        return response()->json([
            'message' => 'OTP verified successfully!',
            'verified' => true,
        ], 200);
    }
}

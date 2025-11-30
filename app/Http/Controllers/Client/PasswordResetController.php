<?php

namespace App\Http\Controllers\Client;


use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;

class PasswordResetController extends Controller
{
    // 📩 Step 1: Send Reset Code
    public function sendResetCode(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Email not found.'], 404);
        }

        // Generate alphanumeric 6-char OTP
        $otp = strtoupper(Str::random(4)) . rand(10, 99);

        $user->reset_code = $otp;
        $user->reset_code_expires_at = Carbon::now()->addMinutes(10);
        $user->save();

        // Send email (for demo, log instead)
        Mail::raw("Your NPIC Café reset code is: $otp", function ($message) use ($user) {
            $message->to($user->email)
                ->subject('NPIC Café Password Reset Code');
        });

        return response()->json(['status' => true, 'message' => 'Reset code sent to your email.']);
    }

    // ✅ Step 2: Verify Code
    public function verifyCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string'
        ]);

        $user = User::where('email', $request->email)
            ->where('reset_code', $request->code)
            ->first();

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Invalid code.'], 400);
        }

        if (Carbon::parse($user->reset_code_expires_at)->isPast()) {
            return response()->json(['status' => false, 'message' => 'Code expired.'], 400);
        }

        return response()->json(['status' => true, 'message' => 'Code verified successfully.']);
    }

    // 🔐 Step 3: Reset Password
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::where('email', $request->email)
            ->where('reset_code', $request->code)
            ->first();

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Invalid reset request.'], 400);
        }

        if (Carbon::parse($user->reset_code_expires_at)->isPast()) {
            return response()->json(['status' => false, 'message' => 'Reset code expired.'], 400);
        }

        $user->password = Hash::make($request->password);
        $user->reset_code = null;
        $user->reset_code_expires_at = null;
        $user->save();

        return response()->json(['status' => true, 'message' => 'Password reset successfully.']);
    }
}

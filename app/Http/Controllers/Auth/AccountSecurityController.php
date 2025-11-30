<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmailRequest;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountSecurityController extends Controller
{
    public function updateEmail(UpdateEmailRequest $request)
    {
        $user = $request->user();
        $user->update(['email' => $request->email]);

        return response()->json([
            'message' => 'Email updated successfully',
            'data' => $user,
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return response()->json(['message' => 'Password updated successfully']);
    }

    public function toggleTwoFA(Request $request)
    {
        $user = $request->user();

        $enabled = $request->boolean('enabled', false);
        $codes = $enabled
            ? collect(range(1, 6))->map(fn () => strtoupper(Str::random(8)))->toArray()
            : [];

        $user->update([
            'two_fa_enabled' => $enabled,
            'backup_codes' => $enabled ? json_encode($codes) : null,
        ]);

        return response()->json([
            'message' => $enabled ? '2FA enabled' : '2FA disabled',
            'twoFA' => $enabled,
            'backupCodes' => $codes,
        ]);
    }
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        $user = $request->user();

        if (!$user->two_fa_enabled || !$user->backup_codes) {
            return response()->json(['message' => '2FA not enabled'], 400);
        }

        $codes = json_decode($user->backup_codes, true) ?? [];

        if (!in_array(strtoupper($validated['code']), $codes)) {
            return response()->json(['message' => 'Invalid 2FA code'], 422);
        }

        // Remove the used code
        $newCodes = array_values(array_diff($codes, [strtoupper($validated['code'])]));
        $user->update(['backup_codes' => json_encode($newCodes)]);

        return response()->json([
            'message' => '2FA verification successful',
            'remainingCodes' => $newCodes,
        ]);
    }
}

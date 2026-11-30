<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Algorithm A: sign in with ID number + password. */
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'id_number' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('id_number', $data['id_number'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }
        if (! $user->is_active) {
            return response()->json(['message' => 'Account disabled.'], 403);
        }

        AuditLogger::log($user, 'auth.login', 'user', $user->user_id);

        return [
            'token' => $user->createToken('requirementpulse', [$user->role])->plainTextToken,
            'user' => $user->only(['user_id', 'id_number', 'full_name', 'email', 'role']),
        ];
    }

    public function me(Request $request)
    {
        return $request->user()->only(['user_id', 'id_number', 'full_name', 'email', 'role']);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'different:current_password', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $user->password_hash = $data['new_password'];
        $user->save();

        $user->tokens()->delete();

        AuditLogger::log($user, 'auth.password_changed', 'user', $user->user_id);

        return response()->json(['message' => 'Password changed successfully. Please sign in again.']);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }
}

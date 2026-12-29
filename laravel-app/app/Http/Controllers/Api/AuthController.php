<?php

namespace App\Http\Controllers\Api;

use App\Actions\CompletePasswordReset;
use App\Http\Controllers\Controller;
use App\Http\Middleware\GenericPasswordResetThrottle;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(6)],
            'role' => ['sometimes', 'in:candidate,employer'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'] ?? 'candidate',
        ]);

        $user->assignRole(($validated['role'] ?? 'candidate') === 'employer' ? 'employer_admin' : 'candidate');
        app(\App\Support\AuditLogger::class)->record($request, 'account.registered', $user, ['role' => $user->role]);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password) || $user->status !== 'active') {
            event(new Failed('web', $user, $credentials));
            return response()->json(['message' => 'Invalid email or password'], 401);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function selectRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'in:candidate,employer'],
        ]);

        $user = $request->user();
        abort_if(filled($user->role), 409, 'Your account role has already been set.');

        $user->update(['role' => $validated['role']]);
        $user->assignRole($validated['role'] === 'employer' ? 'employer_admin' : 'candidate');

        return response()->json([
            'user' => $user->fresh(),
            'message' => 'Role updated',
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($validated);

        return response()->json(['message' => GenericPasswordResetThrottle::MESSAGE]);
    }

    public function resetPassword(Request $request, CompletePasswordReset $completePasswordReset): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = $completePasswordReset($validated);

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'Password reset successful'])
            : response()->json(['message' => __($status)], 400);
    }
}

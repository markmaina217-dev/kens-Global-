<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle(): RedirectResponse
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret'))) {
            return redirect()->away(rtrim((string) config('services.frontend_url'), '/').'/index.html?error=google_auth_failed');
        }

        return Socialite::driver('google')->stateless()->scopes(['openid', 'email', 'profile'])->redirect();
    }

    public function handleGoogleCallback(Request $request, AuditLogger $audit): RedirectResponse
    {
        $frontend = rtrim((string) config('services.frontend_url', 'http://127.0.0.1:5500'), '/');
        $stage = 'google_profile';

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            $stage = 'validate_google_profile';
            $email = mb_strtolower(trim((string) $googleUser->getEmail()));
            $googleId = (string) $googleUser->getId();
            $isVerified = filter_var(
                $googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? false,
                FILTER_VALIDATE_BOOLEAN,
            );

            if ($email === '' || $googleId === '' || ! $isVerified) {
                throw new \RuntimeException('Google did not provide a verified email address.');
            }

            $stage = 'find_or_create_user';
            $user = User::query()->where('google_id', $googleId)->orWhere('email', $email)->first();
            $created = ! $user;

            if ($user && filled($user->google_id) && $user->google_id !== $googleId) {
                throw new \RuntimeException('This email is linked to another Google account.');
            }

            if (! $user) {
                $user = User::create([
                    'name' => $googleUser->getName() ?: strtok($email, '@'),
                    'email' => $email,
                    'password' => Hash::make(Str::random(32)),
                    'role' => null,
                    'google_id' => $googleId,
                    'avatar' => $googleUser->getAvatar(),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            } else {
                $user->forceFill([
                    'google_id' => $user->google_id ?: $googleId,
                    'avatar' => $user->avatar ?: $googleUser->getAvatar(),
                ])->save();
            }

            $stage = 'check_account_status';
            abort_unless($user->status === 'active', 403, 'This account is not active.');

            $stage = 'create_api_token';
            $token = $user->createToken('google_auth_token')->plainTextToken;

            // The SPA stores the bearer token, while the protected dashboard URLs use
            // Laravel's web guard. Establish both so OAuth lands on the dashboard logged in.
            $stage = 'start_web_session';
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            $stage = 'record_login';
            try {
                $audit->record($request, $created ? 'account.registered_with_google' : 'account.google_login', $user);
            } catch (Throwable $auditException) {
                // A nonessential audit-table outage must not prevent a valid bearer-token login.
                Log::warning('Google sign-in audit write failed.', [
                    'exception' => $auditException::class,
                ]);
            }

            $destination = empty($user->role) ? '/select-role.html' : '/index.html';

            return redirect()->away($frontend.$destination.'?token='.urlencode($token));
        } catch (Throwable $exception) {
            Log::error('Google OAuth Error: '.$exception->getMessage());
            Log::warning('Google sign-in callback failed.', [
                'stage' => $stage,
                'exception' => $exception::class,
            ]);

            return redirect()->away($frontend.'/index.html?error=google_auth_failed');
        }
    }
}

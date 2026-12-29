<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GenericPasswordResetThrottle
{
    public const MESSAGE = 'If an account exists for that email address, we have sent a password reset link.';

    public function __construct(private readonly RateLimiter $limiter)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $ipKey = 'password-reset:ip:'.hash('sha256', (string) $request->ip());
        $emailKey = 'password-reset:email:'.hash('sha256', $email);
        $limited = $this->limiter->tooManyAttempts($ipKey, 5)
            || $this->limiter->tooManyAttempts($emailKey, 5);

        $this->limiter->hit($ipKey, 60);
        $this->limiter->hit($emailKey, 60);

        if (! $limited) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return new JsonResponse(['message' => self::MESSAGE]);
        }

        return redirect()->back()->with('status', self::MESSAGE);
    }
}

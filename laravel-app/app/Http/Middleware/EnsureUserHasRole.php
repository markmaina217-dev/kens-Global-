<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        $hasRole = match ($role) {
            'admin' => $user->isAdmin(),
            'candidate' => $user->isCandidate(),
            'employer' => $user->isEmployer(),
            default => false,
        };

        if (! $hasRole) {
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            if ($user->isCandidate()) {
                return redirect()->route('candidate.dashboard');
            }

            if ($user->isEmployer()) {
                return redirect()->route('employer.dashboard');
            }

            abort(403, 'Your account does not have an authorized role.');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $timeoutSeconds = max(1, (int) config('session.idle_timeout', 15)) * 60;
        $lastActivity = $user->last_activity_at;

        if ($lastActivity && $lastActivity->lte(now()->subSeconds($timeoutSeconds))) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('info', 'Your session has expired due to inactivity. Please log in again.');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your session has expired due to inactivity. Please log in again.',
                ], 401);
            }

            return redirect()->route('login');
        }

        if (! $request->routeIs('session.expire')) {
            $user->forceFill(['last_activity_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}

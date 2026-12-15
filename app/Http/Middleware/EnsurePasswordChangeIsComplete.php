<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChangeIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isBorrower() || ! $user->must_change_password) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), ['password.edit', 'password.update', 'logout'], true)) {
            return $next($request);
        }

        return to_route('password.edit')->with('warning', 'Change your temporary password to continue.');
    }
}

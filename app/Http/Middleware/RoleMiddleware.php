<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $allowed = array_map('trim', explode(',', implode(',', $roles)));

        $userRole = $request->user()->role;
        if ($userRole instanceof \BackedEnum) {
            $userRole = $userRole->value;
        }

        if (! in_array($userRole, $allowed, true)) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}

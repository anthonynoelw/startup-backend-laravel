<?php

namespace App\Http\Middleware;

use App\Enums\ApiErrorCodeEnum;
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
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('Unauthorized'),
                    'code' => ApiErrorCodeEnum::UNAUTHORIZED->value,
                ], 403);
            }

            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}

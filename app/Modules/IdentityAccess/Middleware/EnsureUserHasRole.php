<?php

namespace App\Modules\IdentityAccess\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side Role-Based Access Control (RBAC) middleware (QA-01 / Security, Priority 5).
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden. Anda tidak memiliki hak akses untuk fitur ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}

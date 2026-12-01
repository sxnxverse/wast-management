<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'บัญชีผู้ใช้งานของคุณถูกระงับการใช้งาน',
            ], 403);
        }

        $userRole = $user->role->value ?? (string) $user->role;

        if (! in_array($userRole, $roles, true)) {
            return response()->json([
                'message' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (Forbidden)',
            ], 403);
        }

        return $next($request);
    }
}

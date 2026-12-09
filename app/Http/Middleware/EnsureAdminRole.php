<?php

namespace App\Http\Middleware;

use App\Classes\ApiResponseClass;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Ensure the authenticated user is active and holds administrative privileges.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponseClass::sendError('غير مصرح بالدخول. يرجى تسجيل الدخول أولاً.', [], 401);
        }

        if (! $user->is_active) {
            return ApiResponseClass::sendError('هذا الحساب موقوف حالياً. يرجى مراجعة الإدارة.', [], 403);
        }

        if (! in_array($user->role, ['admin', 'super_admin'], true)) {
            return ApiResponseClass::sendError('غير مصرح لهذا الحساب بالوصول إلى لوحة الإدارة.', [], 403);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn theo vai trò (thiết kế mục 5.1: middleware role:admin chặn khu vực /admin).
 * Dùng: ->middleware('role:admin') hoặc 'role:trader'. Nhiều vai trò: 'role:admin,trader'.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn (string $r) => Role::from($r), $roles);

        abort_unless($user && in_array($user->role, $allowed, true), 403, 'Bạn không có quyền truy cập chức năng này.');

        return $next($request);
    }
}

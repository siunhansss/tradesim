<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tài khoản bị khóa không dùng tiếp được phiên đăng nhập đang mở (thiết kế mục 5.3, BR-04).
 * Admin khóa tài khoản thì ở request kế tiếp người dùng bị đăng xuất; với API trả 403.
 */
class EnsureUserIsActive
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                abort(403, 'Tài khoản đang bị khóa.');
            }

            $this->audit->log('auth.forced_logout', $user, 'denied', ['reason' => 'Tài khoản bị khóa'], $user);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Tài khoản đang bị khóa. Vui lòng liên hệ quản trị viên.']);
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn người chưa xác minh email khỏi khu vực Trader và Admin (thiết kế mục 5.1), khi bật
 * TRADESIM_REQUIRE_EMAIL_VERIFICATION. Tắt mặc định để chạy demo khi chưa cấu hình máy chủ mail.
 */
class EnsureEmailIsVerifiedWhenRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('tradesim.require_email_verification')
            && $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            abort_if($request->expectsJson(), 403, 'Bạn cần xác minh địa chỉ email.');

            return redirect()->guest(route('verification.notice'));
        }

        return $next($request);
    }
}

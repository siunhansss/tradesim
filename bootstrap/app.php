<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // REST API chỉ đọc, tiền tố /api/v1 (FR-26, thiết kế mục 6.5).
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Chạy sau Tailscale Funnel (proxy HTTPS): tin header X-Forwarded-* để URL sinh ra là https.
        $middleware->trustProxies(at: '*');

        // Kiểm tra quyền của token Sanctum: prices:read, portfolio:read.
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            // role:admin, role:trader (thiết kế mục 5.1).
            'role' => EnsureRole::class,
        ]);

        // Header bảo mật cho mọi phản hồi (mục 8.2).
        $middleware->append(SecurityHeaders::class);
        // Tài khoản bị khóa bị đăng xuất ngay ở request kế tiếp (thiết kế mục 5.3).
        $middleware->appendToGroup('web', EnsureUserIsActive::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API luôn trả lỗi dạng JSON (401, 403, 422, 429) thay vì chuyển hướng tới trang đăng nhập.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();

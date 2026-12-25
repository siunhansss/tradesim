<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AllocationLimitController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InvestmentIdeaController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\PriceAlertController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TradeController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WatchlistController;
use App\Http\Middleware\EnsureEmailIsVerifiedWhenRequired;
use Illuminate\Support\Facades\Route;

/*
| Danh sách route đầy đủ theo kế hoạch: docs/design/routes.md
| Mỗi nhóm route ghi phân hệ (M01–M10) và người phụ trách.
*/

Route::redirect('/', '/market')->name('home');

// M02 – Thị trường: khách cũng xem được (tác nhân Guest, mục 2).
Route::get('/market', [MarketController::class, 'index'])->name('market.index');
Route::get('/investment-ideas', InvestmentIdeaController::class)->name('ideas.index');
// Giá mới nhất dạng JSON cho bảng giá tự cập nhật (FR-25).
Route::get('/market/live', [MarketController::class, 'live'])->middleware('throttle:120,1')->name('market.live');
Route::get('/market/symbols', [MarketController::class, 'symbols'])->name('market.symbols');
Route::get('/market/{stock:symbol}', [MarketController::class, 'show'])->name('market.show');

// M01 – Xác thực.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    // UC03 – Quên và đặt lại mật khẩu.
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

// UC03 – Xác minh email. Hồ sơ không yêu cầu đã xác minh để người dùng sửa được email sai.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // M01 – Hồ sơ cá nhân.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');
});

// Khu vực Trader (thiết kế mục 6.1: auth, verified).
Route::middleware(['auth', EnsureEmailIsVerifiedWhenRequired::class])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('can:trade')->prefix('learn')->name('learn.')->group(function () {
        Route::get('/', [LearningController::class, 'index'])->name('index');
        Route::get('/{lesson}', [LearningController::class, 'show'])->name('show');
        Route::post('/{lesson}/quiz', [LearningController::class, 'submit'])
            ->middleware('throttle:20,1')->name('submit');
    });

    // M04 – Đặt lệnh: chỉ Trader đang hoạt động, giới hạn 30 lệnh/phút (mục 8.2).
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware(['can:trade', 'throttle:orders'])->name('orders.store');
    Route::get('/orders', [OrderController::class, 'index'])->middleware('can:trade')->name('orders.index');
    // Hủy lệnh: chỉ chủ lệnh, lệnh còn mở (OrderPolicy::cancel).
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->middleware('can:cancel,order')->name('orders.destroy');
    Route::get('/trades', [TradeController::class, 'index'])->middleware('can:trade')->name('trades.index');

    // M03 – Ví ảo và sổ dòng tiền.
    Route::get('/wallet', [WalletController::class, 'index'])->middleware('can:trade')->name('wallet.index');

    // M06 – Quản lý tài chính: tổng quan, báo cáo tháng, CSV.
    Route::middleware('can:trade')->group(function () {
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::get('/finance/reports/{month}', [FinanceController::class, 'report'])->name('finance.report');
        Route::get('/finance/reports/{month}/csv', [FinanceController::class, 'csv'])->name('finance.report.csv');
    });

    // M05 – Danh mục.
    Route::get('/portfolio', [PortfolioController::class, 'index'])->middleware('can:trade')->name('portfolio.index');

    // M09 – Theo dõi, cảnh báo giá, thông báo.
    Route::middleware('can:trade')->group(function () {
        Route::get('/watchlist', [WatchlistController::class, 'index'])->name('watchlist.index');
        Route::post('/watchlist', [WatchlistController::class, 'store'])->name('watchlist.store');
        Route::delete('/watchlist/{stock}', [WatchlistController::class, 'destroy'])->name('watchlist.destroy');
        Route::resource('alerts', PriceAlertController::class)->except(['create', 'show']);
    });

    // M06 – Giới hạn tỷ trọng (quy trình 5.9e, UC20).
    Route::middleware('can:trade')->group(function () {
        Route::get('/allocation-limits', [AllocationLimitController::class, 'index'])->name('limits.index');
        Route::put('/allocation-limits', [AllocationLimitController::class, 'update'])->name('limits.update');
        Route::delete('/allocation-limits/{limit}', [AllocationLimitController::class, 'destroy'])->name('limits.destroy');

        // M09 – Token REST API chỉ đọc (FR-26, UC21).
        Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('tokens.index');
        Route::post('/api-tokens', [ApiTokenController::class, 'store'])->middleware('throttle:10,1')->name('tokens.store');
        Route::delete('/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
    });
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}', [NotificationController::class, 'read'])->name('notifications.read');
});

// M10 – Quản trị: chỉ Admin (FR-02).
Route::middleware(['auth', EnsureEmailIsVerifiedWhenRequired::class, 'role:admin', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('stocks', Admin\StockController::class)->except('show');
    Route::resource('lessons', Admin\LessonController::class)->except(['show', 'destroy']);
    Route::resource('users', Admin\UserController::class);
    // Bút toán ADJUST có lý do và audit log (quy trình 5.8).
    Route::post('/users/{user}/adjust', [Admin\UserController::class, 'adjust'])->name('users.adjust');
    Route::get('/reconcile', [Admin\ReconcileController::class, 'index'])->name('reconcile.index');
    Route::post('/reconcile', [Admin\ReconcileController::class, 'store'])->name('reconcile.store');
    Route::get('/audit-logs', [Admin\AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::get('/settings/monitor', [Admin\SettingController::class, 'monitor'])->name('settings.monitor');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    Route::post('/prices/run', [Admin\SettingController::class, 'runPrices'])->name('prices.run');
    Route::post('/session/close', [Admin\SettingController::class, 'closeSession'])->name('session.close');
});

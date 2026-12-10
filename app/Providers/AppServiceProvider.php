<?php

namespace App\Providers;

use App\Models\MarketSetting;
use App\Models\User;
use App\Policies\ReportPolicy;
use App\Services\FinanceCalculator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Tỷ lệ phí, thuế lấy từ cấu hình thị trường tại thời điểm dùng (BR-13).
        $this->app->bind(FinanceCalculator::class, fn () => new FinanceCalculator(
            feeRate: (float) MarketSetting::value('fee_rate'),
            sellTaxRate: (float) MarketSetting::value('sell_tax_rate'),
        ));
    }

    public function boot(): void
    {
        // Phát hiện lỗi N+1 khi phát triển và kiểm thử (mục 8.4).
        Model::preventLazyLoading(! $this->app->isProduction());

        Paginator::useBootstrapFive();

        // Phân quyền (FR-02): khu vực quản trị chỉ dành cho Admin.
        Gate::define('admin', fn (User $user) => $user->isAdmin() && $user->isActive());
        // Chỉ Trader đang hoạt động mới được đặt lệnh (BR-04).
        Gate::define('trade', fn (User $user) => $user->isTrader() && $user->isActive());
        // Báo cáo tài chính và CSV chỉ của chính chủ tài khoản (mục 8.2).
        Gate::define('view-report', [ReportPolicy::class, 'view']);

        // Giới hạn tần suất (mục 8.2).
        RateLimiter::for('orders', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        // REST API chỉ đọc: 60 yêu cầu mỗi phút cho mỗi người dùng (FR-26).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // Dữ liệu chung cho khung trang: trạng thái phiên, số thông báo chưa đọc.
        View::composer('layouts.app', function (\Illuminate\View\View $view) {
            $user = auth()->user();
            $view->with([
                'tsMarketOpen' => MarketSetting::isMarketOpen(),
                'tsMarketStatus' => MarketSetting::statusLabel(),
                'tsUnread' => $user ? $user->unreadNotifications()->count() : 0,
            ]);
        });

        Blade::directive('money', fn (string $expr) => "<?php echo e(\\App\\Support\\Format::money($expr)); ?>");
        Blade::directive('datetime', fn (string $expr) => "<?php echo e(\\App\\Support\\Format::datetime($expr)); ?>");
    }
}

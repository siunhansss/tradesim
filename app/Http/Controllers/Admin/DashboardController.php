<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\StockStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\JobRun;
use App\Models\MarketSetting;
use App\Models\Order;
use App\Models\Stock;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Trang tổng quan khu vực quản trị (thiết kế mục 6.4, admin.dashboard). */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $tz = config('tradesim.display_timezone');
        $todayStart = now($tz)->startOfDay()->utc();

        $lastRuns = JobRun::query()
            ->whereIn('id', JobRun::query()->select(DB::raw('max(id)'))->groupBy('job'))
            ->orderBy('job')->get();

        return view('admin.dashboard', [
            'stats' => [
                'Nhà đầu tư' => User::query()->where('role', Role::Trader->value)->count(),
                'Tài khoản bị khóa' => User::query()->where('status', UserStatus::Locked->value)->count(),
                'Mã đang giao dịch' => Stock::query()->where('status', StockStatus::Active->value)->count(),
                'Lệnh đang chờ' => Order::query()->whereIn('status', [OrderStatus::Pending->value, OrderStatus::PartiallyFilled->value])->count(),
                'Lần khớp hôm nay' => Trade::query()->where('executed_at', '>=', $todayStart)->count(),
                'Job lỗi (failed_jobs)' => DB::table('failed_jobs')->count(),
            ],
            'marketStatus' => MarketSetting::statusLabel(),
            'marketOpen' => MarketSetting::isMarketOpen(),
            'lastRuns' => $lastRuns,
        ]);
    }
}

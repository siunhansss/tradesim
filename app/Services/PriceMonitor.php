<?php

namespace App\Services;

use App\Models\JobRun;
use App\Models\MarketSession;
use App\Models\MarketSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** Chỉ đọc tín hiệu từ scheduler và nhật ký. Việc xem trang không tạo giá hay giải phóng khóa. */
final class PriceMonitor
{
    public function snapshot(): array
    {
        $now = now();
        $check = PriceSchedule::lastCheck();
        $period = MarketSetting::priceIntervalSeconds();
        $open = MarketSetting::isMarketOpen($now);
        $scheduleLock = PriceSchedule::schedulerLocked();
        $engineLock = PriceSchedule::engineLock()->isLocked();
        $ticks = JobRun::query()->where('job', 'tradesim:prices')->latest('started_at')->latest('id');
        $latest = (clone $ticks)->first();
        $successes = $ticks->where('status', 'ok')->whereNotNull('finished_at')->where('details->updated', '>', 0);
        $last = (clone $successes)->first();
        $automatic = $successes->where('details->actor', 'scheduler')->first();

        $time = $now->getTimestamp();
        $signal = $check['at'] ?? null;
        $silent = $signal === null || $time - $signal > PriceSchedule::SILENCE_SECONDS;
        $lastTick = (int) Cache::get(PriceEngine::LAST_TICK_KEY, 0);
        // Bắt đầu tính trễ từ lúc đến hạn trong phiên hiện tại. Mỗi lần sinh giá đặt lại mốc chờ.
        $dueSince = max($check['due_since'] ?? $time, $lastTick > $time ? 0 : $lastTick + $period);
        $overdue = $time - $dueSince >= PriceSchedule::SILENCE_SECONDS;
        $running = $latest?->status === 'running';
        $slow = $running && $time - $latest->started_at->getTimestamp() >= PriceSchedule::RENEW_SECONDS;

        [$state, $tone, $label, $advice] = match (true) {
            ! $open => ['closed', 'secondary', 'Phiên đã đóng', 'Tạm dừng sinh giá theo trạng thái phiên.'],
            $slow && ! $engineLock => ['interrupted', 'danger', 'Lượt chạy bị gián đoạn', 'Lần chạy gần nhất chưa ghi kết quả và khóa đã hết. Kiểm tra bộ lập lịch.'],
            $slow => ['slow', 'warning', 'Cập nhật kéo dài', 'Lượt cập nhật vẫn giữ khóa. Kiểm tra các lệnh đang xử lý trước khi khởi động lại.'],
            $overdue && ($scheduleLock || $engineLock) => ['locked', 'warning', 'Có thể kẹt khóa', 'Đã quá hạn cập nhật và khóa vẫn còn. Khóa tự hết hạn sau 60 giây nếu không được gia hạn.'],
            $latest?->status === 'failed' => ['failed', 'danger', 'Lượt cập nhật bị lỗi', 'Xem chi tiết ở mục Tác vụ nền gần nhất.'],
            $silent => ['offline', 'warning', 'Chưa nhận tín hiệu từ lịch', 'Kiểm tra php artisan schedule:work. Khi mới khởi động, chờ qua đầu phút tiếp theo.'],
            $overdue => ['delayed', 'warning', 'Giá chậm cập nhật', 'Bộ lập lịch vẫn chạy nhưng tác vụ giá đã quá hạn. Kiểm tra nhật ký Laravel.'],
            $engineLock || $scheduleLock => ['running', 'primary', 'Đang cập nhật', null],
            $latest?->status === 'ok' && ($latest->details['updated'] ?? 0) === 0 => ['empty', 'warning', 'Không có mã được cập nhật', 'Kiểm tra trạng thái giao dịch của các mã cổ phiếu.'],
            ! $automatic || $time - $automatic->finished_at->getTimestamp() > $period + PriceSchedule::SILENCE_SECONDS => ['waiting', 'secondary', 'Chờ lượt tự động', 'Bộ lập lịch đang kiểm tra chu kỳ cập nhật.'],
            default => ['healthy', 'success', 'Hoạt động bình thường', null],
        };

        return [
            'state' => $state,
            'tone' => $tone,
            'label' => $label,
            'advice' => $advice,
            'now' => $now,
            'period' => $period,
            'signal' => $signal ? Carbon::createFromTimestampUTC($signal) : null,
            'silent' => $silent,
            'scheduleLock' => $scheduleLock,
            'engineLock' => $engineLock,
            'latestPriceId' => $latest?->id,
            'last' => $last,
            'automatic' => $automatic,
            'statusLabel' => MarketSetting::statusLabel(),
            'sessions' => MarketSession::query()->orderByDesc('trading_date')->limit(10)->get(),
            'jobs' => JobRun::query()->latest('id')->limit(10)->get(),
        ];
    }
}

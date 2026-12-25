<?php

namespace App\Services;

use App\Enums\StockStatus;
use App\Events\PricesUpdated;
use App\Models\JobRun;
use App\Models\MarketSession;
use App\Models\MarketSetting;
use App\Models\Stock;
use Illuminate\Cache\Lock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Random\Randomizer;
use RuntimeException;
use Throwable;

/**
 * Price Engine (M02, quy trình 5.6): sinh giá mô phỏng theo bước ngẫu nhiên có giới hạn,
 * ghi lịch sử giá, rồi gọi bộ khớp lệnh LO. Mỗi lần chạy ghi một dòng job_runs.
 *
 * Quy tắc giá (docs/design/matching-rules.md):
 * - Giá mới = giá cũ × (1 + r), r ngẫu nhiên đều trong [-price_volatility, +price_volatility].
 * - Làm tròn theo bước giá HOSE, giới hạn trong trần/sàn của phiên.
 * - Chỉ cập nhật mã đang giao dịch, chỉ chạy khi phiên mô phỏng mở.
 */
class PriceEngine
{
    public const SOURCE = 'Giá mô phỏng (Price Engine)';

    /** Khóa cache lưu thời điểm cập nhật giá gần nhất, dùng cho chu kỳ price_interval_seconds. */
    public const LAST_TICK_KEY = 'tradesim:last_price_tick';

    public function __construct(
        private LimitOrderMatcher $matcher,
        private Randomizer $random = new Randomizer,
    ) {}

    /**
     * @return array{status: string, updated: int, fills: int, errors: int}
     */
    public function tick(string $actor = 'scheduler'): array
    {
        // Khóa theo chủ sở hữu dùng chung cho lịch, PowerShell và nút chạy ngay của Admin.
        $lock = PriceSchedule::engineLock();
        if (! $lock->get()) {
            return ['status' => 'busy', 'updated' => 0, 'fills' => 0, 'errors' => 0];
        }

        try {
            // Một tiến trình khác có thể vừa cập nhật sau khi lịch xét điều kiện.
            if ($actor === 'scheduler' && ! self::isDue()) {
                return ['status' => 'busy', 'updated' => 0, 'fills' => 0, 'errors' => 0];
            }

            return $this->runTick($actor, $lock);
        } finally {
            $lock->release();
        }
    }

    private function runTick(string $actor, Lock $lock): array
    {
        $run = JobRun::query()->create([
            'job' => 'tradesim:prices',
            'status' => 'running',
            'details' => ['actor' => $actor],
            'started_at' => now(),
        ]);

        if (! MarketSetting::isMarketOpen()) {
            $run->update(['status' => 'skipped', 'finished_at' => now(), 'details' => ['actor' => $actor, 'reason' => 'Phiên mô phỏng đang đóng']]);

            return ['status' => 'skipped', 'updated' => 0, 'fills' => 0, 'errors' => 0];
        }

        try {
            $now = now();
            $renewAt = $now->getTimestamp() + PriceSchedule::RENEW_SECONDS;
            $keepAlive = static function () use ($lock, &$renewAt): void {
                $time = now()->getTimestamp();
                if ($time < $renewAt) {
                    return;
                }

                if (! $lock->refresh()) {
                    throw new RuntimeException('Đã mất khóa cập nhật giá, dừng xử lý các lệnh còn lại.');
                }
                $renewAt = $time + PriceSchedule::RENEW_SECONDS;
            };
            $prices = $this->updatePrices($now, $keepAlive);
            $keepAlive();
            $updated = count($prices);
            Cache::forever(self::LAST_TICK_KEY, now()->getTimestamp());
            // Lịch sử phiên: mở phiên của ngày nếu chưa mở, đếm số lần cập nhật giá.
            MarketSession::recordTick();
            $match = $this->matcher->run($keepAlive);
            // Giá và thời điểm của chính lần cập nhật này, độc lập với các lần khớp LO.
            PricesUpdated::dispatch(array_keys($prices), $prices, $now->toDateTimeString());

            $status = $match['errors'] === [] ? 'ok' : 'failed';
            $result = ['status' => $status, 'updated' => $updated, 'fills' => $match['fills'], 'errors' => count($match['errors'])];
            $run->update([
                'status' => $status,
                'finished_at' => now(),
                'details' => ['actor' => $actor, 'updated' => $updated, 'fills' => $match['fills'], 'errors' => $match['errors']],
            ]);

            return $result;
        } catch (Throwable $e) {
            // Ghi lỗi để truy vết (mục 8.3); lần chạy sau thử lại an toàn vì mỗi bước nằm trong transaction riêng.
            Log::error('Price Engine lỗi', ['exception' => $e]);
            $run->update(['status' => 'failed', 'finished_at' => now(), 'error' => $e->getMessage()]);

            return ['status' => 'failed', 'updated' => 0, 'fills' => 0, 'errors' => 1];
        }
    }

    /**
     * Lịch chạy gọi mỗi 5 giây; chỉ cập nhật khi đã qua đủ chu kỳ cấu hình (mục 6.2).
     */
    public static function isDue(): bool
    {
        $last = (int) Cache::get(self::LAST_TICK_KEY, 0);

        // Trừ 1 giây dung sai để lịch 5 giây không bị lỡ nhịp khi tác vụ chạy chậm.
        $elapsed = now()->getTimestamp() - $last;

        return $elapsed < 0 || $elapsed >= MarketSetting::priceIntervalSeconds() - 1;
    }

    /** @return array<int, int> Giá mới theo ID cổ phiếu. */
    private function updatePrices(Carbon $now, callable $keepAlive): array
    {
        $volatility = (float) MarketSetting::value('price_volatility');

        return DB::transaction(function () use ($volatility, $now, $keepAlive) {
            $prices = [];
            $stocks = Stock::query()->where('status', StockStatus::Active->value)->lockForUpdate()->get();

            foreach ($stocks as $stock) {
                $price = $this->nextPrice($stock, $volatility);
                $volume = $this->random->getInt(0, 40) * 100;

                $stock->update([
                    'last_price' => $price,
                    'last_price_at' => $now,
                    'price_source' => self::SOURCE,
                    'volume' => $stock->volume + $volume,
                ]);
                $stock->prices()->create([
                    'price' => $price,
                    'volume' => $volume,
                    'source' => self::SOURCE,
                    'recorded_at' => $now,
                ]);
                $prices[$stock->id] = $price;
            }

            // Hủy transaction nếu đã mất khóa trong lúc ghi dữ liệu.
            $keepAlive();

            return $prices;
        });
    }

    public function nextPrice(Stock $stock, float $volatility): int
    {
        $change = ($this->random->getFloat(0, 1) * 2 - 1) * $volatility;
        $raw = $stock->last_price * (1 + $change);
        $tick = Stock::tickSize((int) $raw);
        $rounded = (int) (round($raw / $tick) * $tick);

        return max($stock->floor_price, min($stock->ceiling_price, $rounded));
    }
}

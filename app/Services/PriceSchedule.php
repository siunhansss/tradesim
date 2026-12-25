<?php

namespace App\Services;

use App\Models\MarketSetting;
use Illuminate\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/** Lịch xét giá 5 giây một lần, kể cả khi chưa tới hạn sinh giá. */
final class PriceSchedule
{
    public const MUTEX = 'tradesim:prices:schedule';

    public const LOCK_MINUTES = 1;

    public const RENEW_SECONDS = 20;

    public const SILENCE_SECONDS = 20;

    private const CHECK = 'tradesim:prices:check';

    private const ENGINE = 'tradesim:prices:engine';

    public static function shouldRun(): bool
    {
        // Ghi tín hiệu trước khi Laravel kiểm tra mutex để phân biệt kẹt khóa với lịch đã dừng.
        $now = now()->getTimestamp();
        $previous = self::lastCheck();
        $due = MarketSetting::isMarketOpen() && PriceEngine::isDue();
        $continuous = $now - ($previous['at'] ?? 0) <= self::SILENCE_SECONDS;
        Cache::put(self::CHECK, [
            'at' => $now,
            'due_since' => $due ? ($continuous ? ($previous['due_since'] ?? $now) : $now) : null,
        ], 86400);

        return $due;
    }

    /** @return array{at: int, due_since: int|null}|null */
    public static function lastCheck(): ?array
    {
        return Cache::get(self::CHECK);
    }

    public static function engineLock(): Lock
    {
        return self::lock(self::ENGINE);
    }

    public static function schedulerLocked(): bool
    {
        return self::lock(self::MUTEX)->isLocked();
    }

    private static function lock(string $key): Lock
    {
        $lock = Cache::lock($key, self::LOCK_MINUTES * 60);
        if (! $lock instanceof Lock) {
            throw new RuntimeException('Bộ nhớ đệm cần hỗ trợ khóa Laravel có thể gia hạn.');
        }

        return $lock;
    }
}

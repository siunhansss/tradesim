<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Một phiên mô phỏng theo ngày giao dịch (giờ Việt Nam).
 *
 * @property int $id
 * @property Carbon $trading_date
 * @property string $status scheduled | open | closed
 * @property Carbon|null $opened_at
 * @property Carbon|null $closed_at
 * @property bool $is_manual
 * @property int $price_ticks
 * @property int $cancelled_orders
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class MarketSession extends Model
{
    public const OPEN = 'open';

    public const CLOSED = 'closed';

    protected $fillable = ['trading_date', 'status', 'opened_at', 'closed_at', 'is_manual', 'price_ticks', 'cancelled_orders'];

    protected function casts(): array
    {
        return [
            'trading_date' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'is_manual' => 'boolean',
            'price_ticks' => 'integer',
            'cancelled_orders' => 'integer',
        ];
    }

    /** Phiên của hôm nay (giờ Việt Nam); tạo mới nếu chưa có. */
    public static function today(): self
    {
        $day = Carbon::createFromFormat('Y-m-d', now(config('tradesim.display_timezone'))->toDateString(), 'UTC')->startOfDay();

        return static::query()->firstOrCreate(['trading_date' => $day], ['status' => 'scheduled']);
    }

    /** Ghi nhận một lần cập nhật giá trong phiên: mở phiên nếu chưa mở. */
    public static function recordTick(): void
    {
        $session = static::today();
        if ($session->status !== self::OPEN) {
            $session->fill([
                'status' => self::OPEN,
                'opened_at' => $session->opened_at ?? now(),
                'closed_at' => null,
                'is_manual' => MarketSetting::mode() === MarketSetting::MODE_OPEN,
            ]);
        }
        $session->price_ticks++;
        $session->save();
    }

    /** Ghi nhận chốt phiên. Chạy lại trong ngày chỉ cập nhật bản ghi đã có. */
    public static function recordClose(int $cancelled): self
    {
        $session = static::today();
        $session->fill([
            'status' => self::CLOSED,
            'opened_at' => $session->opened_at ?? now(),
            'closed_at' => now(),
            'is_manual' => $session->is_manual || MarketSetting::mode() !== MarketSetting::MODE_AUTO,
            'cancelled_orders' => $session->cancelled_orders + $cancelled,
        ])->save();

        return $session;
    }
}

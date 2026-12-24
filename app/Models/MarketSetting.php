<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Cấu hình thị trường dạng khóa – giá trị (mục 6.2, thiết kế mục 4.2 market_settings).
 *
 * Trạng thái phiên (market_mode):
 * - auto: mở theo lịch phiên mô phỏng trading_sessions, thứ Hai đến thứ Sáu (mặc định theo mục 6.2);
 * - open: Admin mở phiên thủ công khi demo (UC27);
 * - closed: Admin đóng phiên.
 *
 * @property int $id
 * @property string $key
 * @property string $value
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class MarketSetting extends Model
{
    public const MODE_AUTO = 'auto';

    public const MODE_OPEN = 'open';

    public const MODE_CLOSED = 'closed';

    public const MODES = [
        self::MODE_AUTO => 'Theo lịch phiên',
        self::MODE_OPEN => 'Mở thủ công (demo)',
        self::MODE_CLOSED => 'Đóng phiên',
    ];

    public const DEFAULTS = [
        'market_mode' => [self::MODE_AUTO, 'Trạng thái phiên: auto (theo lịch), open (mở thủ công), closed (đóng)'],
        'trading_sessions' => ['09:00-11:30,13:00-14:45', 'Lịch phiên mô phỏng thứ Hai đến thứ Sáu (giờ Việt Nam)'],
        'fee_rate' => ['0.0015', 'Tỷ lệ phí giao dịch cho cả mua và bán'],
        'sell_tax_rate' => ['0.001', 'Tỷ lệ thuế bán mô phỏng'],
        'initial_capital' => ['100000000', 'Vốn khởi tạo cho tài khoản mới (VND)'],
        'price_interval_seconds' => ['30', 'Chu kỳ cập nhật giá trong phiên (giây)'],
        'snapshot_time' => ['15:05', 'Giờ chụp ảnh danh mục cuối ngày (giờ Việt Nam)'],
        'price_volatility' => ['0.011', 'Biên dao động giá tối đa mỗi lần cập nhật (1,1%)'],
        'max_fill_per_tick' => ['1000', 'Khối lượng khớp tối đa cho một lệnh LO mỗi lần cập nhật giá'],
    ];

    protected $fillable = ['key', 'value', 'description'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('market_settings'));
        static::deleted(fn () => Cache::forget('market_settings'));
    }

    /** @return array<string, string> */
    public static function allValues(): array
    {
        return Cache::rememberForever('market_settings', fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        return static::allValues()[$key] ?? $default ?? (self::DEFAULTS[$key][0] ?? null);
    }

    public static function put(string $key, string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function mode(): string
    {
        // Khi chưa lưu cấu hình (ví dụ CSDL test trống) dùng giá trị mặc định theo môi trường.
        $mode = (string) static::value('market_mode', config('tradesim.default_market_mode'));

        return array_key_exists($mode, self::MODES) ? $mode : self::MODE_AUTO;
    }

    /** Phiên có mở để nhận lệnh mới và cập nhật giá không (BR-04). */
    public static function isMarketOpen(?CarbonInterface $at = null): bool
    {
        return match (static::mode()) {
            self::MODE_OPEN => true,
            self::MODE_CLOSED => false,
            default => static::isWithinTradingHours($at),
        };
    }

    /** Thời điểm nằm trong lịch phiên mô phỏng, thứ Hai đến thứ Sáu, giờ Việt Nam (mục 6.2). */
    public static function isWithinTradingHours(?CarbonInterface $at = null): bool
    {
        $local = Carbon::instance($at ?? now())->setTimezone(config('tradesim.display_timezone'));
        if ($local->isWeekend()) {
            return false;
        }
        $hm = $local->format('H:i');
        foreach (static::tradingSessions() as [$start, $end]) {
            if ($hm >= $start && $hm < $end) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lịch phiên dạng [["09:00", "11:30"], ["13:00", "14:45"]].
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function tradingSessions(): array
    {
        $sessions = [];
        foreach (explode(',', (string) static::value('trading_sessions')) as $range) {
            if (preg_match('/^\s*(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})\s*$/', $range, $m) && $m[1] < $m[2]) {
                $sessions[] = [$m[1], $m[2]];
            }
        }

        return $sessions;
    }

    /** Nhãn trạng thái phiên cho giao diện, ví dụ "Phiên đang mở · theo lịch". */
    public static function statusLabel(): string
    {
        $open = static::isMarketOpen();
        $suffix = match (static::mode()) {
            self::MODE_OPEN => 'mở thủ công',
            self::MODE_CLOSED => 'Admin đóng phiên',
            default => 'theo lịch '.collect(static::tradingSessions())->map(fn ($s) => "{$s[0]}–{$s[1]}")->implode(', ').', T2–T6',
        };

        return ($open ? 'Phiên đang mở' : 'Phiên đã đóng').' · '.$suffix;
    }

    public static function initialCapital(): int
    {
        return (int) static::value('initial_capital');
    }

    public static function maxFillPerTick(): int
    {
        return max(100, intdiv((int) static::value('max_fill_per_tick'), 100) * 100);
    }

    /** Giờ kết thúc muộn nhất trong ngày, kể cả khi các khoảng nhập không theo thứ tự. */
    public static function closeTime(): ?string
    {
        $ends = array_column(static::tradingSessions(), 1);

        return $ends === [] ? null : max($ends);
    }

    /** Chu kỳ cập nhật giá, tối thiểu 5 giây (mục 6.2: khi demo có thể giảm còn 5 giây). */
    public static function priceIntervalSeconds(): int
    {
        return max(5, (int) static::value('price_interval_seconds'));
    }
}

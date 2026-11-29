<?php

namespace App\Models;

use App\Enums\StockStatus;
use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Mã cổ phiếu và giá gần nhất (M02).
 *
 * @property int $id
 * @property string $symbol
 * @property string $name
 * @property string $exchange
 * @property string|null $industry
 * @property string|null $description
 * @property int $reference_price
 * @property int $ceiling_price
 * @property int $floor_price
 * @property int $last_price
 * @property int $volume
 * @property Carbon|null $last_price_at
 * @property string $price_source
 * @property StockStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Stock extends Model
{
    /** @use HasFactory<StockFactory> */
    use HasFactory;

    /** Biên độ dao động HOSE: ±7% so với giá tham chiếu. */
    public const PRICE_BAND = 0.07;

    /** Trong phiên, giá không được cập nhật quá số phút này thì coi là đã cũ. */
    public const STALE_MINUTES = 5;

    protected $fillable = [
        'symbol', 'name', 'exchange', 'industry', 'description',
        'reference_price', 'ceiling_price', 'floor_price', 'last_price',
        'volume', 'last_price_at', 'price_source', 'status',
    ];

    protected static function booted(): void
    {
        // Danh sách mã cho ô tìm nhanh ở thanh trên được cache 5 phút; thêm/sửa mã thì làm mới.
        static::saved(function (self $stock) {
            if ($stock->wasRecentlyCreated || $stock->wasChanged(['symbol', 'name', 'status'])) {
                Cache::forget('ts:nav-symbols');
            }
        });
        static::deleted(fn () => Cache::forget('ts:nav-symbols'));
    }

    protected function casts(): array
    {
        return [
            'reference_price' => 'integer',
            'ceiling_price' => 'integer',
            'floor_price' => 'integer',
            'last_price' => 'integer',
            'volume' => 'integer',
            'last_price_at' => 'datetime',
            'status' => StockStatus::class,
        ];
    }

    /** Bước giá HOSE theo mức giá. */
    public static function tickSize(int $price): int
    {
        return match (true) {
            $price < 10_000 => 10,
            $price < 50_000 => 50,
            default => 100,
        };
    }

    /** Tính trần/sàn từ giá tham chiếu, làm tròn vào trong theo bước giá. */
    public static function priceBand(int $reference): array
    {
        $ceiling = (int) floor($reference * (1 + self::PRICE_BAND));
        $floor = (int) ceil($reference * (1 - self::PRICE_BAND));

        return [
            'ceiling_price' => intdiv($ceiling, self::tickSize($ceiling)) * self::tickSize($ceiling),
            'floor_price' => (int) (ceil($floor / self::tickSize($floor)) * self::tickSize($floor)),
        ];
    }

    /** @return HasMany<StockPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(StockPrice::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Trade, $this> */
    public function trades(): HasMany
    {
        return $this->hasMany(Trade::class);
    }

    /** @return HasMany<Holding, $this> */
    public function holdings(): HasMany
    {
        return $this->hasMany(Holding::class);
    }

    /** @return HasMany<PriceAlert, $this> */
    public function priceAlerts(): HasMany
    {
        return $this->hasMany(PriceAlert::class);
    }

    /**
     * Giá đã cũ (quy trình 5.2, 5.9a): chưa từng có giá, hoặc phiên đang mở mà giá không được
     * cập nhật quá STALE_MINUTES phút. Ngoài phiên, giá đóng cửa là giá định giá hợp lệ (mục 6.2).
     */
    public function isStale(?bool $marketOpen = null): bool
    {
        if ($this->last_price_at === null) {
            return true;
        }
        $marketOpen ??= MarketSetting::isMarketOpen();

        return $marketOpen && $this->last_price_at->lt(now()->subMinutes(self::STALE_MINUTES));
    }

    /** Mã hiển thị trên bảng giá (đang giao dịch hoặc tạm ngừng). */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', '!=', StockStatus::Hidden->value);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }
        $query->where(function (Builder $q) use ($term) {
            $q->where('symbol', 'like', '%'.strtoupper($term).'%')
                ->orWhere('name', 'like', '%'.$term.'%');
        });
    }

    public function isTradable(): bool
    {
        return $this->status === StockStatus::Active;
    }

    public function change(): int
    {
        return $this->last_price - $this->reference_price;
    }

    public function changePercent(): float
    {
        return $this->reference_price > 0 ? $this->change() / $this->reference_price * 100 : 0.0;
    }

    /** Lớp màu theo quy ước bảng giá: trần, tăng, tham chiếu, giảm, sàn. */
    public function priceClass(?int $price = null): string
    {
        $price ??= $this->last_price;

        return match (true) {
            $price >= $this->ceiling_price => 'px-ceil',
            $price <= $this->floor_price => 'px-floor',
            $price === $this->reference_price => 'px-ref',
            $price > $this->reference_price => 'px-up',
            default => 'px-down',
        };
    }

    /** Có lệnh, giao dịch hoặc nắm giữ thì không được xóa, chỉ được ngừng hiển thị. */
    public function hasTradingHistory(): bool
    {
        return $this->orders()->exists() || $this->trades()->exists() || $this->holdings()->exists();
    }
}

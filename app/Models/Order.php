<?php

namespace App\Models;

use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Lệnh mua/bán (M04). Tài sản giữ trước cho phần chưa khớp nằm ngay trên lệnh.
 *
 * @property int $id
 * @property int $user_id
 * @property int $stock_id
 * @property OrderSide $side
 * @property OrderType $type
 * @property int $quantity
 * @property int|null $limit_price
 * @property int $filled_quantity
 * @property string|null $avg_fill_price
 * @property int $reserved_amount
 * @property int $reserved_quantity
 * @property OrderStatus $status
 * @property string|null $reject_reason
 * @property string $request_key
 * @property bool $over_limit_confirmed đã xác nhận vượt ngưỡng tỷ trọng (quy trình 5.9e)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Stock $stock
 */
class Order extends Model
{
    protected $fillable = [
        'user_id', 'stock_id', 'side', 'type', 'quantity', 'limit_price',
        'filled_quantity', 'avg_fill_price', 'reserved_amount', 'reserved_quantity',
        'status', 'reject_reason', 'request_key', 'over_limit_confirmed',
    ];

    protected $attributes = [
        'over_limit_confirmed' => false,
    ];

    protected function casts(): array
    {
        return [
            'side' => OrderSide::class,
            'type' => OrderType::class,
            'status' => OrderStatus::class,
            'quantity' => 'integer',
            'limit_price' => 'integer',
            'filled_quantity' => 'integer',
            'avg_fill_price' => 'decimal:4',
            'reserved_amount' => 'integer',
            'reserved_quantity' => 'integer',
            'over_limit_confirmed' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Stock, $this> */
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    /** @return HasMany<Trade, $this> */
    public function trades(): HasMany
    {
        return $this->hasMany(Trade::class);
    }

    /** @return MorphMany<WalletTransaction, $this> */
    public function walletTransactions(): MorphMany
    {
        return $this->morphMany(WalletTransaction::class, 'reference');
    }

    public function remainingQuantity(): int
    {
        return $this->quantity - $this->filled_quantity;
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }
}

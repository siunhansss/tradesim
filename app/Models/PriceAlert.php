<?php

namespace App\Models;

use App\Enums\AlertCondition;
use App\Enums\AlertStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Cảnh báo giá (M09, quy trình 5.7).
 *
 * @property int $id
 * @property int $user_id
 * @property int $stock_id
 * @property AlertCondition $condition
 * @property int $target_price
 * @property AlertStatus $status
 * @property Carbon|null $triggered_at
 * @property int|null $triggered_price
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Stock $stock
 */
class PriceAlert extends Model
{
    /** Tối đa số cảnh báo đang bật cho mỗi người dùng (BR-19). */
    public const MAX_ACTIVE_PER_USER = 20;

    protected $fillable = ['user_id', 'stock_id', 'condition', 'target_price', 'status', 'triggered_at', 'triggered_price'];

    protected function casts(): array
    {
        return [
            'condition' => AlertCondition::class,
            'status' => AlertStatus::class,
            'target_price' => 'integer',
            'triggered_price' => 'integer',
            'triggered_at' => 'datetime',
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
}

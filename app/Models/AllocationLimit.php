<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ngưỡng tỷ trọng tối đa (quy trình 5.9e, FR-21, UC20).
 * stock_id = null là ngưỡng chung cho mọi mã; ngưỡng riêng của một mã được ưu tiên hơn ngưỡng chung.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $stock_id
 * @property string $max_weight phần trăm, ví dụ "40.00"
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Stock|null $stock
 */
class AllocationLimit extends Model
{
    protected $fillable = ['user_id', 'stock_id', 'max_weight'];

    protected function casts(): array
    {
        return [
            'max_weight' => 'decimal:2',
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

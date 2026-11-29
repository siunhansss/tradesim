<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ví ảo của một nhà đầu tư (M03). Tiền lưu DECIMAL(18,0), đọc ra số nguyên đồng.
 *
 * @property int $id
 * @property int $user_id
 * @property int $balance tổng số dư, đã gồm tiền đang giữ
 * @property int $reserved tiền đang giữ cho lệnh mua chờ
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
class Wallet extends Model
{
    protected $fillable = ['user_id', 'balance', 'reserved'];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'reserved' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<WalletTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /** Số dư khả dụng = tổng số dư - tiền đang giữ. */
    public function available(): int
    {
        return $this->balance - $this->reserved;
    }
}

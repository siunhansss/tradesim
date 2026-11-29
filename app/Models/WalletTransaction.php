<?php

namespace App\Models;

use App\Enums\LedgerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Bút toán sổ tiền: chỉ tạo mới, không cập nhật hay xóa (BR-14).
 *
 * @property int $id
 * @property int $wallet_id
 * @property LedgerType $type
 * @property int $amount
 * @property int $balance_after
 * @property int $reserved_after
 * @property string|null $reference_type
 * @property int|null $reference_id
 * @property string|null $idempotency_key
 * @property string|null $note
 * @property Carbon $created_at
 * @property-read Wallet $wallet
 */
class WalletTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'wallet_id', 'type', 'amount', 'balance_after', 'reserved_after',
        'reference_type', 'reference_id', 'idempotency_key', 'note',
    ];

    protected function casts(): array
    {
        return [
            'type' => LedgerType::class,
            'amount' => 'integer',
            'balance_after' => 'integer',
            'reserved_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Wallet, $this> */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}

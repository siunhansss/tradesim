<?php

namespace App\Models;

use App\Enums\OrderSide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Một lần khớp lệnh. Không sửa, không xóa (BR-06). Lưu tỷ lệ phí, thuế áp dụng (BR-13).
 *
 * @property int $id
 * @property int $order_id
 * @property int $user_id
 * @property int $stock_id
 * @property OrderSide $side
 * @property int $quantity
 * @property int $price
 * @property int $value
 * @property int $fee
 * @property int $tax
 * @property string $fee_rate
 * @property string $tax_rate
 * @property int|null $realized_pnl
 * @property Carbon $executed_at
 * @property-read Order $order
 * @property-read User $user
 * @property-read Stock $stock
 */
class Trade extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'user_id', 'stock_id', 'side', 'quantity', 'price', 'value',
        'fee', 'tax', 'fee_rate', 'tax_rate', 'realized_pnl', 'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'side' => OrderSide::class,
            'quantity' => 'integer',
            'price' => 'integer',
            'value' => 'integer',
            'fee' => 'integer',
            'tax' => 'integer',
            'fee_rate' => 'decimal:6',
            'tax_rate' => 'decimal:6',
            'realized_pnl' => 'integer',
            'executed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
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

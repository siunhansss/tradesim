<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ảnh chụp danh mục cuối ngày (quy trình 5.9c, BR-16). Bản lưu tái tạo được, không phải nguồn gốc (BR-14).
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $snapshot_date
 * @property int $cash
 * @property int $stock_value
 * @property int $total_assets
 * @property int $net_invested vốn đầu tư ròng tại ngày chụp
 * @property int $realized_pnl
 * @property int $unrealized_pnl
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
class PortfolioSnapshot extends Model
{
    protected $fillable = ['user_id', 'snapshot_date', 'cash', 'stock_value', 'total_assets', 'net_invested', 'realized_pnl', 'unrealized_pnl'];

    protected function casts(): array
    {
        return [
            'snapshot_date' => 'date',
            'cash' => 'integer',
            'stock_value' => 'integer',
            'total_assets' => 'integer',
            'net_invested' => 'integer',
            'realized_pnl' => 'integer',
            'unrealized_pnl' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PortfolioSnapshotItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PortfolioSnapshotItem::class);
    }
}

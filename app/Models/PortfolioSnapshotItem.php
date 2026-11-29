<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $portfolio_snapshot_id
 * @property int $stock_id
 * @property int $quantity
 * @property int $price giá định giá đã dùng
 * @property int $value
 * @property string $weight tỷ trọng %
 * @property-read PortfolioSnapshot $snapshot
 * @property-read Stock $stock
 */
class PortfolioSnapshotItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['portfolio_snapshot_id', 'stock_id', 'quantity', 'price', 'value', 'weight'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price' => 'integer',
            'value' => 'integer',
            'weight' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<PortfolioSnapshot, $this> */
    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(PortfolioSnapshot::class, 'portfolio_snapshot_id');
    }

    /** @return BelongsTo<Stock, $this> */
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}

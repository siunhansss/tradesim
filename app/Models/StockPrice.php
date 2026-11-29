<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lịch sử giá theo thời điểm, kèm nguồn dữ liệu (BR-12).
 *
 * @property int $id
 * @property int $stock_id
 * @property int $price
 * @property int $volume
 * @property string $source
 * @property Carbon $recorded_at
 * @property-read Stock $stock
 */
class StockPrice extends Model
{
    public $timestamps = false;

    protected $fillable = ['stock_id', 'price', 'volume', 'source', 'recorded_at'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'volume' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Stock, $this> */
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}

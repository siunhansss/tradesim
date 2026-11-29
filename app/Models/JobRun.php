<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Lịch sử chạy tác vụ nền (mục 8.3). run_date là ngày nghiệp vụ được xử lý (chụp ảnh, chốt phiên).
 *
 * @property int $id
 * @property string $job
 * @property string $status
 * @property Carbon|null $run_date
 * @property array<string, mixed>|null $details
 * @property string|null $error
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 */
class JobRun extends Model
{
    public $timestamps = false;

    protected $fillable = ['job', 'status', 'run_date', 'details', 'error', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'run_date' => 'date',
            'details' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $position
 * @property bool $published
 * @property int $quiz_version
 * @property array $quiz
 * @property-read int|null $best_score
 * @property-read int|null $attempts_count
 */
class Lesson extends Model
{
    public const PASS_SCORE = 2;

    public const PRACTICE_ROUTES = [
        'market.index' => 'Bảng giá',
        'wallet.index' => 'Ví và dòng tiền',
        'orders.index' => 'Sổ lệnh',
        'portfolio.index' => 'Danh mục',
        'finance.index' => 'Tài chính và báo cáo',
        'limits.index' => 'Giới hạn tỷ trọng',
        'watchlist.index' => 'Theo dõi và cảnh báo',
    ];

    protected $fillable = [
        'position', 'title', 'objective', 'body', 'example', 'show_candle',
        'exercise', 'practice_route', 'quiz', 'published',
    ];

    protected $hidden = ['quiz'];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'show_candle' => 'boolean',
            'quiz' => 'array',
            'quiz_version' => 'integer',
        ];
    }

    /** @return HasMany<LessonAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(LessonAttempt::class);
    }

    /** @param  list<int>  $answers */
    public function grade(array $answers): int
    {
        $score = 0;
        foreach ($this->quiz as $index => $question) {
            if ($answers[$index] === $question['correct']) {
                $score++;
            }
        }

        return $score;
    }
}

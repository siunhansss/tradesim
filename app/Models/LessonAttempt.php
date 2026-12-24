<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonAttempt extends Model
{
    protected $fillable = ['user_id', 'quiz_version', 'answers', 'score'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'score' => 'integer'];
    }
}

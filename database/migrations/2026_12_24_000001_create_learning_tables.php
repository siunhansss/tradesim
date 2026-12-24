<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $content = File::get(database_path('data/lessons-v1.json'));
        $lessons = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('position');
            $table->string('title');
            $table->string('objective');
            $table->text('body');
            $table->text('example');
            $table->boolean('show_candle')->default(false);
            $table->text('exercise');
            $table->string('practice_route');
            $table->json('quiz');
            $table->unsignedInteger('quiz_version')->default(1);
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->index(['published', 'position']);
        });

        Schema::create('lesson_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quiz_version');
            $table->json('answers');
            $table->unsignedTinyInteger('score');
            $table->timestamps();
            $table->index(['user_id', 'lesson_id', 'quiz_version']);
        });

        // Nội dung khởi đầu cho cả hệ thống đã có tài khoản, không cần chạy lại seeder demo.
        foreach ($lessons as $index => $lesson) {
            DB::table('lessons')->insert([
                ...$lesson,
                'position' => ($index + 1) * 10,
                'published' => true,
                'quiz' => json_encode($lesson['quiz'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_attempts');
        Schema::dropIfExists('lessons');
    }
};

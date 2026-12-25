<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        $lessons = json_decode(File::get(database_path('data/lessons-v2.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($lessons) {
            $position = (int) DB::table('lessons')->max('position');
            $now = now();

            foreach ($lessons as $lesson) {
                // Giữ cả bài đã ẩn hoặc đổi tên nếu chạy lại sau khi rollback.
                if (DB::table('lessons')->where('title', $lesson['title'])
                    ->orWhere('objective', $lesson['objective'])->exists()) {
                    continue;
                }

                // Khi đạt giới hạn của biểu mẫu, giao diện sắp xếp tiếp theo id.
                $position = min(99999, $position + 10);
                DB::table('lessons')->insert([
                    ...$lesson,
                    'position' => $position,
                    'published' => true,
                    'quiz' => json_encode($lesson['quiz'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Giữ nội dung Admin đã sửa và lịch sử làm bài. Xóa bài sẽ xóa cả lượt làm theo khóa ngoại.
    }
};

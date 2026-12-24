<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveLessonRequest;
use App\Models\Lesson;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function index(): View
    {
        $lessons = Lesson::query()->select(['id', 'position', 'published', 'title', 'quiz_version'])
            ->orderBy('position')->orderBy('id')->paginate(20);

        return view('admin.lessons.index', compact('lessons'));
    }

    public function create(): View
    {
        $lesson = new Lesson(['position' => min(99999, (int) Lesson::query()->max('position') + 10)]);

        return view('admin.lessons.form', compact('lesson'));
    }

    public function store(SaveLessonRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit) {
            $lesson = Lesson::query()->create($request->lessonData());
            $audit->log('lesson.created', $lesson, details: ['published' => $lesson->published]);
        });

        return redirect()->route('admin.lessons.index')->with('success', 'Đã tạo bài học.');
    }

    public function edit(Lesson $lesson): View
    {
        return view('admin.lessons.form', compact('lesson'));
    }

    public function update(SaveLessonRequest $request, Lesson $lesson, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $lesson, $audit) {
            $current = Lesson::query()->lockForUpdate()->findOrFail($lesson->id);
            $data = $request->lessonData();
            // Thứ tự khóa của đối tượng JSON có thể thay đổi sau khi lưu trên MySQL.
            if ($this->orderedKeys($current->quiz) !== $this->orderedKeys($data['quiz'])) {
                $current->quiz_version++;
            }

            $current->fill($data)->save();
            $audit->log('lesson.updated', $current, details: [
                'published' => $current->published,
                'quiz_version' => $current->quiz_version,
            ]);
        });

        return redirect()->route('admin.lessons.index')->with('success', 'Đã lưu bài học.');
    }

    private function orderedKeys(array $quiz): array
    {
        return array_map(function (array $question) {
            ksort($question);

            return $question;
        }, $quiz);
    }
}

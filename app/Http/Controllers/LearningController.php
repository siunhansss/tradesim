<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LearningController extends Controller
{
    public function index(Request $request): View
    {
        $mine = fn ($query) => $query->where('user_id', $request->user()->id)
            ->whereColumn('lesson_attempts.quiz_version', 'lessons.quiz_version');

        $lessons = Lesson::query()->where('published', true)
            ->select(['id', 'title', 'objective'])
            ->withMax(['attempts as best_score' => $mine], 'score')
            ->withCount(['attempts' => $mine])
            ->orderBy('position')->orderBy('id')->get();

        $completed = $lessons->where('best_score', '>=', Lesson::PASS_SCORE)->count();
        $next = $lessons->first(fn ($lesson) => (int) $lesson->best_score < Lesson::PASS_SCORE);

        return view('learn.index', compact('lessons', 'completed', 'next'));
    }

    public function show(Request $request, Lesson $lesson): View
    {
        abort_unless($lesson->published, 404);

        $attempts = $lesson->attempts()->where('user_id', $request->user()->id)
            ->where('quiz_version', $lesson->quiz_version);
        $best = (clone $attempts)->max('score');
        $latest = $request->boolean('retry') ? null : $attempts->latest('id')->first();
        $next = Lesson::query()->where('published', true)
            ->where(fn ($query) => $query->where('position', '>', $lesson->position)
                ->orWhere(fn ($same) => $same->where('position', $lesson->position)->where('id', '>', $lesson->id)))
            ->orderBy('position')->orderBy('id')->first(['id', 'title']);

        return view('learn.show', compact('lesson', 'best', 'latest', 'next'));
    }

    public function submit(Request $request, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->published, 404);

        $data = $request->validate([
            'quiz_version' => ['required', 'integer'],
            'answers' => ['required', 'array', 'list', 'size:3'],
            'answers.*' => ['required', 'integer', 'in:0,1,2'],
        ], [
            'answers.required' => 'Hãy chọn đáp án cho cả ba câu.',
            'answers.size' => 'Hãy trả lời đủ ba câu trước khi nộp.',
            'answers.list' => 'Cần một đáp án cho từng câu hỏi.',
            'answers.*.in' => 'Đáp án phải là một trong ba lựa chọn.',
        ]);

        DB::transaction(function () use ($request, $lesson, $data) {
            // Không chấm câu trả lời cũ theo đề vừa được quản trị viên thay đổi.
            $current = Lesson::query()->where('published', true)->sharedLock()->findOrFail($lesson->id);
            if ($current->quiz_version !== (int) $data['quiz_version']) {
                throw ValidationException::withMessages(['quiz_version' => 'Đề đã thay đổi. Hãy đọc lại câu hỏi mới và làm lại bài.']);
            }

            $answers = array_map('intval', $data['answers']);
            $current->attempts()->create([
                'user_id' => $request->user()->id,
                'quiz_version' => $current->quiz_version,
                'answers' => $answers,
                'score' => $current->grade($answers),
            ]);
        });

        return redirect(route('learn.show', $lesson).'#quiz');
    }
}

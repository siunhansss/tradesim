<?php

namespace App\Http\Requests\Admin;

use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') === true;
    }

    public function rules(): array
    {
        return [
            'position' => ['required', 'integer', 'between:1,99999'],
            'title' => ['required', 'string', 'max:160'],
            'objective' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'example' => ['required', 'string', 'max:2000'],
            'show_candle' => ['required', 'boolean'],
            'exercise' => ['required', 'string', 'max:1000'],
            'practice_route' => ['required', 'string', Rule::in(array_keys(Lesson::PRACTICE_ROUTES))],
            'published' => ['required', 'boolean'],
            'quiz' => ['required', 'array', 'list', 'size:3'],
            'quiz.*' => ['required', 'array:prompt,choices,correct,explanation'],
            'quiz.*.prompt' => ['required', 'string', 'max:500', 'distinct:strict'],
            'quiz.*.choices' => ['required', 'array', 'list', 'size:3'],
            'quiz.*.choices.*' => ['required', 'string', 'max:300'],
            'quiz.*.correct' => ['required', 'integer', 'in:0,1,2'],
            'quiz.*.explanation' => ['required', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach ($this->input('quiz') as $i => $question) {
                    if (count(array_unique($question['choices'])) !== 3) {
                        $validator->errors()->add("quiz.$i.choices", 'Ba lựa chọn của mỗi câu phải khác nhau.');
                    }
                }
            },
        ];
    }

    public function lessonData(): array
    {
        $data = $this->validated();
        foreach ($data['quiz'] as $index => $question) {
            $data['quiz'][$index]['correct'] = (int) $question['correct'];
        }

        return $data;
    }

    public function attributes(): array
    {
        return [
            'position' => 'thứ tự',
            'title' => 'tên bài',
            'objective' => 'mục tiêu',
            'body' => 'nội dung',
            'example' => 'ví dụ',
            'exercise' => 'bài thực hành',
            'practice_route' => 'trang thực hành',
            'quiz.*.prompt' => 'câu hỏi',
            'quiz.*.choices.*' => 'lựa chọn',
            'quiz.*.correct' => 'đáp án đúng',
            'quiz.*.explanation' => 'giải thích',
        ];
    }
}

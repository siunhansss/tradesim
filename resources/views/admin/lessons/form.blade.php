@extends('layouts.app')

@section('title', $lesson->exists ? 'Chỉnh sửa bài học' : 'Thêm bài học')

@section('content')
<x-page-head :title="$lesson->exists ? 'Chỉnh sửa bài học' : 'Thêm bài học'" subtitle="Dùng văn bản thuần. Mỗi bài có một ví dụ, bài thực hành và ba câu trắc nghiệm.">
    <a class="btn btn-outline-secondary" href="{{ route('admin.lessons.index') }}">Danh sách bài học</a>
</x-page-head>

<form method="post" action="{{ $lesson->exists ? route('admin.lessons.update', $lesson) : route('admin.lessons.store') }}">
    @csrf
    @if ($lesson->exists)
        @method('PUT')
    @endif
    <div class="card mb-4">
        <div class="card-body row g-3 mx-0 pt-0">
            <div class="col-md-8">
                <label class="form-label" for="title">Tên bài học</label>
                <input id="title" class="form-control" name="title" value="{{ old('title', $lesson->title) }}" maxlength="160" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="position">Thứ tự trong lộ trình</label>
                <input id="position" class="form-control" type="number" name="position" value="{{ old('position', $lesson->position) }}" min="1" max="99999" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="objective">Mục tiêu</label>
                <input id="objective" class="form-control" name="objective" value="{{ old('objective', $lesson->objective) }}" maxlength="255" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="body">Kiến thức chính</label>
                <textarea id="body" class="form-control" name="body" rows="7" maxlength="10000" required>{{ old('body', $lesson->body) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label" for="example">Ví dụ</label>
                <textarea id="example" class="form-control" name="example" rows="3" maxlength="2000" required>{{ old('example', $lesson->example) }}</textarea>
                <input type="hidden" name="show_candle" value="0">
                <label class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="show_candle" value="1" @checked(old('show_candle', $lesson->show_candle))>
                    <span class="form-check-label">Hiện hình minh họa nến tăng dưới ví dụ</span>
                </label>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="exercise">Hướng dẫn thực hành</label>
                <textarea id="exercise" class="form-control" name="exercise" rows="3" maxlength="1000" required>{{ old('exercise', $lesson->exercise) }}</textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="practice_route">Trang thực hành</label>
                <select class="form-select" id="practice_route" name="practice_route" required>
                    @foreach (\App\Models\Lesson::PRACTICE_ROUTES as $route => $label)
                        <option value="{{ $route }}" @selected(old('practice_route', $lesson->practice_route) === $route)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <h2 class="h5">Kiểm tra nhanh</h2>
    <p class="text-body-secondary">Sửa câu hỏi, lựa chọn, đáp án hoặc lời giải sẽ tạo phiên bản đề mới. Người học cần làm lại bài này để được tính vào tiến độ mới.</p>
    @for ($i = 0; $i < 3; $i++)
        @php($question = $lesson->quiz[$i] ?? [])
        <fieldset class="card card-body mb-3">
            <legend class="fs-6 fw-semibold">Câu {{ $i + 1 }}</legend>
            <label class="form-label" for="prompt-{{ $i }}">Nội dung câu hỏi</label>
            <textarea id="prompt-{{ $i }}" name="quiz[{{ $i }}][prompt]" class="form-control mb-3" rows="2" maxlength="500" required>{{ old("quiz.$i.prompt", $question['prompt'] ?? '') }}</textarea>
            @foreach (['A', 'B', 'C'] as $k => $letter)
                <div class="input-group mb-2">
                    <label class="input-group-text" for="choice-{{ $i }}-{{ $k }}">{{ $letter }}</label>
                    <input class="form-control" id="choice-{{ $i }}-{{ $k }}" name="quiz[{{ $i }}][choices][{{ $k }}]" value="{{ old("quiz.$i.choices.$k", $question['choices'][$k] ?? '') }}" maxlength="300" required>
                </div>
            @endforeach
            <label class="form-label mt-2" for="correct-{{ $i }}">Đáp án đúng</label>
            <select class="form-select mb-3" id="correct-{{ $i }}" name="quiz[{{ $i }}][correct]" required>
                <option value="">Chọn đáp án</option>
                @foreach (['A', 'B', 'C'] as $k => $letter)
                    <option value="{{ $k }}" @selected((string) old("quiz.$i.correct", $question['correct'] ?? '') === (string) $k)>{{ $letter }}</option>
                @endforeach
            </select>
            <label class="form-label" for="explanation-{{ $i }}">Giải thích sau khi nộp bài</label>
            <textarea id="explanation-{{ $i }}" class="form-control" name="quiz[{{ $i }}][explanation]" rows="2" maxlength="1000" required>{{ old("quiz.$i.explanation", $question['explanation'] ?? '') }}</textarea>
        </fieldset>
    @endfor
    <div class="card card-body d-flex flex-md-row gap-3 align-items-md-center">
        <label class="form-label mb-0" for="published">Trạng thái</label>
        <select id="published" name="published" class="form-select w-auto me-md-auto">
            <option value="0">Ẩn với người học</option>
            <option value="1" @selected(old('published', $lesson->published))>Hiển thị trong lộ trình</option>
        </select>
        <a class="btn btn-outline-secondary" href="{{ route('admin.lessons.index') }}">Hủy</a>
        <button class="btn btn-primary" type="submit">Lưu bài học</button>
    </div>
</form>
@endsection

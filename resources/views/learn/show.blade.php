@extends('layouts.app')

@section('title', $lesson->title)

@push('styles')
<style>
    .lesson-copy { white-space: pre-line; line-height: 1.8; overflow-wrap: anywhere; }
    .lesson-option { cursor: pointer; }
    .lesson-option:hover, .lesson-option:has(:checked) { background: var(--bs-primary-bg-subtle); }
    .lesson-option:focus-within { outline: 2px solid var(--bs-primary); outline-offset: 2px; }
    #quiz { scroll-margin-top: 6rem; }
</style>
@endpush

@section('content')
<a class="d-inline-block text-decoration-none mb-3" href="{{ route('learn.index') }}"><i class="bi bi-arrow-left"></i> Lộ trình học</a>
<x-page-head :title="$lesson->title" :subtitle="$lesson->objective">
    @if ($best !== null)
        <span class="badge {{ $best >= \App\Models\Lesson::PASS_SCORE ? 'text-bg-success' : 'text-bg-secondary' }}">
            Điểm cao nhất {{ $best }}/3
        </span>
    @endif
</x-page-head>
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <article class="card h-100">
            <div class="card-body p-lg-4">
                <h2 class="h5">Kiến thức chính</h2>
                <p class="lesson-copy">{{ $lesson->body }}</p>
                <div class="bg-body-tertiary border-start border-4 border-primary rounded-end p-3">
                    <h2 class="h6"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i> Ví dụ</h2>
                    <p class="lesson-copy mb-0">{{ $lesson->example }}</p>
                    @if ($lesson->show_candle)
                        <svg viewBox="0 0 340 168" width="340" class="mw-100 d-block mx-auto mt-2" role="img" aria-label="Nến tăng. Từ trên xuống là giá cao nhất, giá đóng cửa, giá mở cửa và giá thấp nhất.">
                            <path d="M72 14 V154" stroke="currentColor" stroke-width="2"/>
                            <rect x="46" y="49" width="52" height="70" rx="3" fill="var(--bs-success)"/>
                            <path d="M75 14 H136 M100 49 H136 M100 119 H136 M75 154 H136" stroke="currentColor" stroke-dasharray="3 3"/>
                            <g fill="currentColor" font-size="13">
                                <text x="146" y="19">Cao nhất</text>
                                <text x="146" y="54">Đóng cửa</text>
                                <text x="146" y="124">Mở cửa</text>
                                <text x="146" y="159">Thấp nhất</text>
                            </g>
                        </svg>
                        <p class="text-center text-body-secondary small mb-0">Nến tăng · Giá đóng cửa cao hơn giá mở cửa</p>
                    @endif
                </div>
            </div>
        </article>
    </div>
    <div class="col-lg-4">
        <aside class="card">
            <div class="card-body">
                <h2 class="h5"><i class="bi bi-pencil-square text-primary me-1"></i> Tự thực hành</h2>
                <p class="lesson-copy">{{ $lesson->exercise }}</p>
                <a class="btn btn-outline-primary w-100" href="{{ route($lesson->practice_route) }}" target="_blank" rel="noopener">
                    {{ \App\Models\Lesson::PRACTICE_ROUTES[$lesson->practice_route] }} <i class="bi bi-box-arrow-up-right ms-1"></i>
                    <span class="visually-hidden">(mở thẻ mới)</span>
                </a>
                <p class="small text-body-secondary mt-2 mb-0">Bài học không yêu cầu đặt lệnh. Mở trang thực hành để quan sát, rồi quay lại đây làm bài.</p>
            </div>
        </aside>
    </div>
</div>
<section class="card mb-3" id="quiz" aria-labelledby="quiz-title">
    <div class="card-body p-lg-4">
        <h2 class="h5" id="quiz-title">{{ $latest ? 'Kết quả lần gần nhất' : 'Kiểm tra nhanh' }}</h2>
        @if ($latest)
            <div class="alert {{ $latest->score >= \App\Models\Lesson::PASS_SCORE ? 'alert-success' : 'alert-warning' }}">
                <strong>Đúng {{ $latest->score }}/3 câu.</strong>
                @if ($latest->score >= \App\Models\Lesson::PASS_SCORE)
                    Bạn đã hoàn thành bài học.
                @elseif ($best >= \App\Models\Lesson::PASS_SCORE)
                    Bài vẫn được tính hoàn thành theo điểm cao nhất.
                @else
                    Đọc lại lời giải rồi thử lại để đạt ít nhất 2 câu đúng.
                @endif
            </div>
            @foreach ($lesson->quiz as $i => $question)
                @php
                    $chosen = $latest->answers[$i];
                    $right = $chosen === $question['correct'];
                @endphp
                <div class="mb-3 border-bottom pb-3 text-break">
                    <h3 class="h6">{{ $loop->iteration }}. {{ $question['prompt'] }}</h3>
                    <div class="{{ $right ? 'text-success' : 'text-danger' }}">
                        <strong>{{ $right ? 'Đúng' : 'Chưa đúng' }}</strong> · Bạn chọn {{ $question['choices'][$chosen] }}
                    </div>
                    @unless ($right)
                        <div class="fw-semibold">Đáp án đúng — {{ $question['choices'][$question['correct']] }}</div>
                    @endunless
                    <p class="mt-1 mb-0">{{ $question['explanation'] }}</p>
                </div>
            @endforeach
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="{{ route('learn.show', ['lesson' => $lesson, 'retry' => 1]) }}#quiz">Làm lại</a>
                @if ($next && $best >= \App\Models\Lesson::PASS_SCORE)
                    <a class="btn btn-primary text-break" href="{{ route('learn.show', $next) }}">Bài tiếp theo · {{ $next->title }} <i class="bi bi-arrow-right"></i></a>
                @else
                    <a class="btn btn-outline-secondary" href="{{ route('learn.index') }}">Xem tiến độ</a>
                @endif
            </div>
        @else
            <p class="text-body-secondary">Chọn một đáp án cho mỗi câu. Đúng ít nhất 2/3 câu để hoàn thành.</p>
            <form method="post" action="{{ route('learn.submit', $lesson) }}">
                @csrf
                <input type="hidden" name="quiz_version" value="{{ $lesson->quiz_version }}">
                @foreach ($lesson->quiz as $i => $question)
                    <fieldset class="mb-4">
                        <legend class="float-none fs-6 fw-semibold text-break">{{ $loop->iteration }}. {{ $question['prompt'] }}</legend>
                        @foreach ($question['choices'] as $option => $label)
                            <label class="lesson-option d-flex align-items-start gap-2 border rounded-3 p-3 mb-2">
                                <input class="form-check-input flex-shrink-0" type="radio" name="answers[{{ $i }}]" value="{{ $option }}" required
                                    @checked(! $errors->has('quiz_version') && in_array(old("answers.$i"), [$option, (string) $option], true))>
                                <span class="text-break">{{ $label }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endforeach
                <button class="btn btn-primary" type="submit">Nộp bài và xem lời giải</button>
            </form>
        @endif
    </div>
</section>
@endsection

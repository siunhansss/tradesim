@extends('layouts.app')

@section('title', 'Học tập')

@section('content')
<x-page-head title="Học tập" subtitle="Luyện đầu tư và quản lý tài chính bằng tiền ảo." />
@if ($lessons->isEmpty())
    <div class="card card-body text-center py-5">Chưa có bài học được công bố.</div>
@else
    @php
        $total = $lessons->count();
        $percent = round(100 * $completed / $total);
        $started = $lessons->sum('attempts_count') > 0;
    @endphp
    <div class="card mb-4 border-primary-subtle bg-primary-subtle">
        <div class="card-body p-lg-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <div class="fw-semibold text-primary-emphasis small mb-2">
                        <i class="bi bi-mortarboard me-1" aria-hidden="true"></i> {{ $completed }}/{{ $total }} bài đã hoàn thành
                    </div>
                    <h2 class="h4 mb-2">{{ $next?->title ?? 'Bạn đã hoàn thành lộ trình!' }}</h2>
                    <p class="mb-0">{{ $next ? 'Trả lời đúng ít nhất 2 trong 3 câu để hoàn thành mỗi bài. Bạn có thể làm lại để cải thiện điểm.' : 'Bạn có thể xem lại lời giải hoặc thử sức lần nữa. Điểm cao nhất được giữ lại.' }}</p>
                </div>
                <div class="col-lg-4">
                    <div class="d-flex justify-content-between small mb-2"><span>Tiến độ của bạn</span><strong>{{ $percent }}%</strong></div>
                    <div class="progress bg-body mb-3" role="progressbar" aria-label="Tiến độ học tập" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" style="height: 8px">
                        <div class="progress-bar" style="width: {{ $percent }}%"></div>
                    </div>
                    <a href="{{ route('learn.show', $next ?? $lessons->first()) }}" class="btn btn-primary w-100">
                        {{ $next ? ($started ? 'Tiếp tục học' : 'Bắt đầu học') : 'Ôn từ bài đầu' }} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <h2 class="h5 mb-3">Lộ trình học</h2>
    <ol class="list-unstyled d-grid gap-3">
        @foreach ($lessons as $item)
            @php($passed = $item->best_score >= \App\Models\Lesson::PASS_SCORE)
            <li class="card {{ $next?->id === $item->id ? 'border-primary' : '' }}">
                <div class="card-body d-flex align-items-start gap-3 flex-wrap flex-sm-nowrap">
                    <span class="badge rounded-pill p-2 {{ $passed ? 'bg-success-subtle text-success-emphasis' : 'bg-body-secondary text-body' }}">
                        Bài {{ $loop->iteration }}
                    </span>
                    <div class="flex-grow-1 min-w-0">
                        <h3 class="h6 mb-1"><a class="stretched-link text-body text-decoration-none" href="{{ route('learn.show', $item) }}">{{ $item->title }}</a></h3>
                        <p class="mb-1 small text-body-secondary">{{ $item->objective }}</p>
                        @if ($item->attempts_count)
                            <span class="small">Điểm cao nhất <strong>{{ $item->best_score }}/3</strong> · {{ $item->attempts_count }} lượt làm</span>
                        @endif
                    </div>
                    <span class="small fw-semibold text-nowrap {{ $passed ? 'text-success' : 'text-primary' }}">
                        @if ($passed)
                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Đã hoàn thành
                        @elseif ($item->attempts_count)
                            <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Ôn lại
                        @else
                            Vào học <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        @endif
                    </span>
                </div>
            </li>
        @endforeach
    </ol>
@endif
@endsection

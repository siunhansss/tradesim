@extends('layouts.app')

@section('title', 'Quản trị')

@section('content')
@include('admin._nav')

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0 me-auto">Tổng quan quản trị</h1>
    <span class="badge {{ $marketOpen ? 'text-bg-success' : 'text-bg-danger' }}">{{ $marketStatus }}</span>
    <a href="{{ route('admin.settings.edit') }}" class="btn btn-sm btn-outline-primary">Mở/đóng phiên</a>
</div>

<div class="row g-3 mb-4">
    @foreach ($stats as $label => $value)
        <div class="col-6 col-lg-2">
            <div class="card h-100"><div class="card-body">
                <div class="text-secondary small text-uppercase">{{ $label }}</div>
                <div class="fs-4 fw-semibold num">@money($value)</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Lần chạy gần nhất của từng tác vụ nền</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Tác vụ</th><th>Bắt đầu</th><th>Ngày nghiệp vụ</th><th>Kết quả</th><th>Lỗi</th></tr></thead>
            <tbody>
            @forelse ($lastRuns as $run)
                <tr>
                    <td class="num small">{{ $run->job }}</td>
                    <td class="num small">@datetime($run->started_at)</td>
                    <td class="num small">{{ $run->run_date?->format('d/m/Y') ?? '—' }}</td>
                    <td><span class="badge text-bg-{{ ['ok' => 'success', 'skipped' => 'secondary', 'failed' => 'danger'][$run->status] ?? 'warning' }}">{{ $run->status }}</span></td>
                    <td class="small text-danger">{{ \Illuminate\Support\Str::limit($run->error, 120) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-3">Chưa có tác vụ nào chạy.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="small text-secondary mt-2">Job lỗi được ghi vào bảng failed_jobs; chạy lại bằng <code>php artisan queue:retry all</code>. Ảnh chụp danh mục của ngày bị lỗi chạy lại bằng <code>php artisan tradesim:snapshot --date=YYYY-MM-DD</code>.</p>
@endsection

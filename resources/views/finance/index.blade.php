@extends('layouts.app')

@section('title', 'Tài chính')

@section('content')
@php
    $s = $summary;
    $tone = fn ($v) => $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
    $F = \App\Support\Format::class;
@endphp
<x-page-head title="Quản lý tài chính danh mục" subtitle="Tổng quan tài sản, hiệu suất theo thời gian và báo cáo tháng." icon="bi-graph-up">
    <a href="{{ route('finance.report.csv', now(config('tradesim.display_timezone'))->format('Y-m')) }}" class="btn btn-outline-secondary"><i class="bi bi-download"></i> CSV tháng này</a>
</x-page-head>
<div class="mb-3">@include('finance._tabs')</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Tổng tài sản" :value="$F::money($s['total_assets']).' đ'" icon="bi-wallet2" /></div>
    <div class="col-6 col-lg-3"><x-stat label="ROI từ đầu" :value="$F::percent($s['roi'])" icon="bi-percent" :tone="$s['profit'] > 0 ? 'success' : ($s['profit'] < 0 ? 'danger' : 'primary')" :value-class="$tone($s['profit'])" :hint="'<span class='.($tone($s['profit']) ?: 'x').'>'.$F::signed($s['profit']).' đ</span>'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Đỉnh tổng tài sản" :value="$peak ? $F::money($peak).' đ' : '–'" icon="bi-trophy" tone="warning" hint="theo ảnh chụp cuối ngày" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Sụt giảm tối đa (MDD)" :value="number_format($mdd, 2, ',', '.').'%'" icon="bi-arrow-down-right-circle" :tone="$mdd > 0 ? 'danger' : 'primary'" :value-class="$mdd > 0 ? 'text-danger' : ''" hint="từ một đỉnh trước đó" /></div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-activity me-1 text-secondary"></i> Tổng tài sản theo ngày</div>
    <div class="card-body">
        @if ($snapshots->count() < 2)
            <x-empty icon="bi-graph-up" :text="'Cần ít nhất 2 ảnh chụp cuối ngày để vẽ biểu đồ. Ảnh chụp được tạo lúc '.\App\Models\MarketSetting::value('snapshot_time').' mỗi ngày làm việc hoặc khi quản trị viên chốt phiên. Hiện có '.$snapshots->count().' ảnh chụp.'" />
        @else
            <div style="height: 300px"><canvas id="assetChart" role="img" aria-label="Biểu đồ tổng tài sản theo ngày"></canvas></div>
        @endif
    </div>
    <div class="card-footer small text-secondary">Ảnh chụp lưu tiền mặt, giá trị cổ phiếu và giá định giá lúc cuối ngày (quy trình 5.9c). Mỗi ngày tối đa một ảnh chụp.</div>
</div>

@include('finance._overview')

<div class="card">
    <div class="card-header"><i class="bi bi-calendar3 me-1 text-secondary"></i> Báo cáo theo tháng</div>
    <div class="list-group list-group-flush">
        @foreach ($months as $m)
            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                <span class="fw-semibold"><i class="bi bi-file-earmark-text text-secondary me-2"></i>Tháng {{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $m.'-01')->format('m/Y') }}</span>
                <span class="d-flex gap-2">
                    <a href="{{ route('finance.report', $m) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> Xem</a>
                    <a href="{{ route('finance.report.csv', $m) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i> CSV</a>
                </span>
            </div>
        @endforeach
    </div>
</div>
@endsection

@if ($snapshots->count() >= 2)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const canvas = document.getElementById('assetChart');
        let chart;
        function draw() {
            window.tsChartDefaults();
            const c = window.tsChartColors();
            const grad = canvas.getContext('2d').createLinearGradient(0, 0, 0, 300);
            grad.addColorStop(0, c.primary + '40');
            grad.addColorStop(1, c.primary + '00');
            chart?.destroy();
            chart = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: @json($chartLabels),
                    datasets: [{ label: 'Tổng tài sản', data: @json($chartValues), borderColor: c.primary, backgroundColor: grad, fill: true, tension: .25, pointRadius: 3, pointHoverRadius: 5, borderWidth: 2 }],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: (x) => ' ' + x.parsed.y.toLocaleString('vi-VN') + ' đ' } } },
                    scales: { x: { grid: { display: false } }, y: { ticks: { callback: (v) => v.toLocaleString('vi-VN') } } },
                },
            });
        }
        draw();
        document.addEventListener('ts:theme', draw);
    })();
</script>
@endpush
@endif

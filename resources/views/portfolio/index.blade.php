@extends('layouts.app')

@section('title', 'Danh mục')

@section('content')
@php
    $s = $summary;
    $tone = fn ($v) => $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
    $toneKey = fn ($v) => $v > 0 ? 'success' : ($v < 0 ? 'danger' : 'primary');
    $F = \App\Support\Format::class;
@endphp

<x-page-head title="Danh mục đầu tư" subtitle="Cổ phiếu đang nắm giữ, giá vốn, lãi/lỗ và phân bổ tài sản." icon="bi-pie-chart">
    <a href="{{ route('market.index') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Đặt lệnh mới</a>
</x-page-head>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="row g-3">
            <div class="col-6 col-xl-4"><x-stat label="Tổng tài sản" :value="$F::money($s['total_assets']).' đ'" icon="bi-wallet2" /></div>
            <div class="col-6 col-xl-4"><x-stat label="ROI" :value="$F::percent($s['roi'])" icon="bi-percent" :tone="$toneKey($s['profit'])" :value-class="$tone($s['profit'])" /></div>
            <div class="col-6 col-xl-4"><x-stat label="Giá trị cổ phiếu" :value="$F::money($s['stock_value']).' đ'" icon="bi-bar-chart" tone="warning" /></div>
            <div class="col-6 col-xl-4"><x-stat label="Lãi/lỗ chưa thực hiện" :value="$F::signed($s['unrealized']).' đ'" icon="bi-hourglass-split" :tone="$toneKey($s['unrealized'])" :value-class="$tone($s['unrealized'])" /></div>
            <div class="col-6 col-xl-4"><x-stat label="Lãi/lỗ đã thực hiện" :value="$F::signed($s['realized']).' đ'" icon="bi-check2-circle" :tone="$toneKey($s['realized'])" :value-class="$tone($s['realized'])" /></div>
            <div class="col-6 col-xl-4"><x-stat label="Tiền mặt" :value="$F::money($s['cash']).' đ'" icon="bi-cash-stack" tone="info" /></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart me-1 text-secondary"></i> Phân bổ tài sản</div>
            <div class="card-body">
                <div style="height: 240px"><canvas id="allocationChart" role="img" aria-label="Biểu đồ phân bổ tài sản theo mã và tiền mặt"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-briefcase me-1 text-secondary"></i> Đang nắm giữ</div>
    @if ($open->isEmpty())
        <x-empty icon="bi-bar-chart-line" text="Chưa nắm giữ cổ phiếu nào.">
            <a href="{{ route('market.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Vào bảng giá để đặt lệnh đầu tiên</a>
        </x-empty>
    @else
        <div class="table-responsive">
            <table class="table table-hover ts-table-stack">
                <thead>
                <tr>
                    <th>@include('partials.sort-link', ['column' => 'symbol', 'label' => 'Mã'])</th>
                    <th class="text-end">KL</th>
                    <th class="text-end">Khả dụng</th>
                    <th class="text-end">Giá vốn TB</th>
                    <th class="text-end">Giá hiện tại</th>
                    <th class="text-end">@include('partials.sort-link', ['column' => 'value', 'label' => 'Giá trị'])</th>
                    <th class="text-end">@include('partials.sort-link', ['column' => 'unrealized', 'label' => 'Lãi/lỗ chưa TH'])</th>
                    <th class="text-end">@include('partials.sort-link', ['column' => 'unrealized_percent', 'label' => '%'])</th>
                    <th class="text-end">Lãi/lỗ đã TH</th>
                    <th class="text-end">@include('partials.sort-link', ['column' => 'weight', 'label' => 'Tỷ trọng'])</th>
                    <th class="text-end"><span class="visually-hidden">Thao tác</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($open as $row)
                    <tr>
                        <td class="ts-cell-head">
                            <a href="{{ route('market.show', $row['symbol']) }}" class="ts-symbol fs-6 {{ $row['price_class'] }}">{{ $row['symbol'] }}</a>
                            <div class="small text-secondary d-none d-md-block text-truncate" style="max-width:180px" title="{{ $row['name'] }}">{{ $row['name'] }}</div>
                        </td>
                        <td class="text-end num" data-label="Khối lượng">@money($row['quantity'])</td>
                        <td class="text-end num" data-label="Khả dụng">@money($row['available'])@if ($row['available'] < $row['quantity'])<div class="small text-secondary">giữ @money($row['quantity'] - $row['available'])</div>@endif</td>
                        <td class="text-end num" data-label="Giá vốn TB">@money($row['average_cost'])</td>
                        <td class="text-end num fw-semibold {{ $row['price_class'] }}" data-label="Giá hiện tại" title="Nguồn: {{ $row['price_source'] }}">
                            <span>@money($row['price'])@if ($row['stale']) <span class="badge text-bg-warning">Giá cũ</span>@endif<div class="small text-secondary fw-normal text-nowrap">@datetime($row['price_at'], 'd/m H:i')</div></span>
                        </td>
                        <td class="text-end num" data-label="Giá trị">@money($row['value'])</td>
                        <td class="text-end num fw-semibold {{ $tone($row['unrealized']) }}" data-label="Lãi/lỗ chưa TH">{{ $F::signed($row['unrealized']) }}</td>
                        <td class="text-end num {{ $tone($row['unrealized']) }}" data-label="%">{{ $F::percent($row['unrealized_percent']) }}</td>
                        <td class="text-end num {{ $tone($row['realized']) }}" data-label="Lãi/lỗ đã TH">{{ $F::signed($row['realized']) }}</td>
                        <td class="text-end num" data-label="Tỷ trọng">
                            <span>{{ number_format($row['weight'], 1, ',', '.') }}%
                                <span class="progress mt-1" style="height:4px;width:64px;display:inline-flex;vertical-align:middle" role="presentation"><span class="progress-bar" style="width: {{ min(100, $row['weight']) }}%"></span></span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap" data-label="">
                            <a href="{{ route('market.show', ['stock' => $row['symbol'], 'side' => 'buy']) }}#order-ticket" class="btn btn-sm btn-outline-secondary" title="Mua thêm">Mua</a>
                            <a href="{{ route('market.show', ['stock' => $row['symbol'], 'side' => 'sell']) }}#order-ticket" class="btn btn-sm btn-outline-danger" title="Bán">Bán</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <div class="card-footer small text-secondary">
        Giá vốn bình quân gia quyền, đã gồm phí mua. Lãi/lỗ chưa thực hiện tính theo giá mô phỏng gần nhất, chưa trừ phí và thuế khi bán (mục 6.2).
    </div>
</div>

@if ($closed->isNotEmpty())
    <div class="card">
        <div class="card-header"><i class="bi bi-archive me-1 text-secondary"></i> Vị thế đã bán hết</div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Mã</th><th class="text-end">Lãi/lỗ đã thực hiện</th></tr></thead>
                <tbody>
                @foreach ($closed as $row)
                    <tr>
                        <td><span class="ts-symbol">{{ $row['symbol'] }}</span> <span class="small text-secondary">{{ $row['name'] }}</span></td>
                        <td class="text-end num fw-semibold {{ $tone($row['realized']) }}">{{ $F::signed($row['realized']) }} đ</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const data = @json($allocation);
        const palette = ['#2563eb', '#0a8f53', '#a21caf', '#0e8fb0', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#65a30d', '#db2777'];
        const canvas = document.getElementById('allocationChart');
        let chart;
        function draw() {
            window.tsChartDefaults();
            chart?.destroy();
            const cash = getComputedStyle(document.documentElement).getPropertyValue('--ts-border').trim();
            chart = new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: data.map(d => d.label),
                    datasets: [{
                        data: data.map(d => d.value),
                        backgroundColor: data.map((d, i) => d.label === 'Tiền mặt' ? cash : palette[i % palette.length]),
                        borderWidth: 0,
                        hoverOffset: 6,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: { callbacks: { label: (c) => {
                            const total = c.dataset.data.reduce((a, b) => a + b, 0);
                            return ' ' + c.label + ': ' + c.parsed.toLocaleString('vi-VN') + ' đ (' + (c.parsed / total * 100).toFixed(1).replace('.', ',') + '%)';
                        } } },
                    },
                },
            });
        }
        draw();
        document.addEventListener('ts:theme', draw);
    })();
</script>
@endpush

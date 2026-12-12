@extends('layouts.app')

@section('title', $stock->symbol)

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('market.index') }}"><i class="bi bi-bar-chart-line"></i> Bảng giá</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $stock->symbol }}</li>
    </ol>
</nav>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h1 class="h2 mb-0">{{ $stock->symbol }}</h1>
                            <span class="badge text-bg-secondary">{{ $stock->exchange }}</span>
                            @if (! $stock->isTradable())<span class="badge text-bg-warning">{{ $stock->status->label() }}</span>@endif
                        </div>
                        <div class="text-secondary mt-1">{{ $stock->name }}{{ $stock->industry ? ' · '.$stock->industry : '' }}</div>
                        @if ($canTrade)
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                @if ($watching)
                                    <form method="POST" action="{{ route('watchlist.destroy', $stock) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-warning"><i class="bi bi-star-fill"></i> Đang theo dõi</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('watchlist.store') }}">
                                        @csrf
                                        <input type="hidden" name="stock_id" value="{{ $stock->id }}">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-star"></i> Theo dõi</button>
                                    </form>
                                @endif
                                <a href="{{ route('alerts.index', ['stock_id' => $stock->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bell"></i> Đặt cảnh báo giá</a>
                            </div>
                        @endif
                    </div>
                    <div class="text-end">
                        <div class="display-6 num lh-1 {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="last_price">@money($stock->last_price)</div>
                        <div class="mt-2"><span class="ts-change-badge num {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="change_text">{{ \App\Support\Format::signed($stock->change()) }} ({{ \App\Support\Format::percent($stock->changePercent()) }})</span></div>
                        <div class="small text-secondary mt-1">Đơn vị: đồng</div>
                    </div>
                </div>

                <div class="row g-2 mt-3 text-center">
                    @foreach ([['Trần', $stock->ceiling_price, 'px-ceil'], ['Tham chiếu', $stock->reference_price, 'px-ref'], ['Sàn', $stock->floor_price, 'px-floor'], ['Tổng KL', $stock->volume, '']] as [$label, $value, $cls])
                        <div class="col-6 col-md-3">
                            <div class="ts-tile">
                                <div class="small text-secondary">{{ $label }}</div>
                                <div class="fw-bold num {{ $cls }}" @if ($label === 'Tổng KL') data-live="{{ $stock->symbol }}" data-field="volume" @endif>@money($value)</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @php
                    $intro = $stock->description ?: ($stock->name.' ('.$stock->symbol.') là mã cổ phiếu niêm yết trên sàn '.$stock->exchange
                        .($stock->industry ? ', hoạt động trong lĩnh vực '.$stock->industry.'.' : '.'));
                @endphp
                <div class="mt-3 pt-3 border-top">
                    <div class="small fw-semibold mb-1"><i class="bi bi-building me-1 text-secondary"></i> Giới thiệu doanh nghiệp</div>
                    <p class="small text-secondary mb-0">{{ $intro }}</p>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-activity me-1 text-secondary"></i> Diễn biến giá</span>
                <span class="small text-secondary fw-normal">{{ count($chartPrices) }} điểm gần nhất</span>
            </div>
            <div class="card-body">
                <div style="height: 320px">
                    <canvas id="priceChart" aria-label="Biểu đồ giá {{ $stock->symbol }}" role="img"></canvas>
                </div>
                <p class="small text-secondary mt-3 mb-0">
                    <i class="bi bi-broadcast"></i> Nguồn: <strong data-live="{{ $stock->symbol }}" data-field="price_source">{{ $stock->price_source }}</strong> · Cập nhật: <span class="num" data-live="{{ $stock->symbol }}" data-field="price_at_text">@datetime($stock->last_price_at)</span> · Bước giá <span class="num">@money(\App\Models\Stock::tickSize($stock->last_price))</span> đ
                </p>
                @if ($stock->isStale($marketOpen))
                    <div class="alert alert-warning py-2 small mt-2 mb-0"><i class="bi bi-exclamation-triangle"></i> Giá của {{ $stock->symbol }} đã cũ (chưa cập nhật trong {{ \App\Models\Stock::STALE_MINUTES }} phút). Đây không phải giá thời gian thực.</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ts-sticky">
            @include('market._order-ticket')
        </div>
    </div>
</div>
@endsection

@include('partials.live-prices', ['symbols' => [$stock->symbol]])

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const labels = @json($chartLabels);
        const prices = @json($chartPrices);
        const reference = {{ $stock->reference_price }};
        const canvas = document.getElementById('priceChart');
        let chart;
        function draw() {
            window.tsChartDefaults();
            const c = window.tsChartColors();
            const grad = canvas.getContext('2d').createLinearGradient(0, 0, 0, 320);
            grad.addColorStop(0, c.primary + '40');
            grad.addColorStop(1, c.primary + '00');
            chart?.destroy();
            chart = new Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        { label: 'Giá', data: prices, borderColor: c.primary, backgroundColor: grad, fill: true, tension: .25, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 },
                        { label: 'Tham chiếu', data: prices.map(() => reference), borderColor: c.ref, borderDash: [5, 5], pointRadius: 0, fill: false, borderWidth: 1.5 },
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: { callbacks: { label: (x) => ' ' + x.dataset.label + ': ' + x.parsed.y.toLocaleString('vi-VN') + ' đ' } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
                        y: { ticks: { callback: (v) => v.toLocaleString('vi-VN') } },
                    },
                },
            });
        }
        draw();
        document.addEventListener('ts:theme', draw);
    })();
</script>
@endpush

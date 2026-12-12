@extends('layouts.app')

@section('title', 'Bảng giá')

@section('content')
<x-page-head title="Bảng giá mô phỏng" icon="bi-bar-chart-line">
    <a href="{{ route('ideas.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-lightbulb"></i> Ý tưởng đầu tư</a>
    <span class="ts-market-pill {{ $marketOpen ? 'open' : 'closed' }}" id="market-status" title="{{ $statusLabel }}"><span class="ts-pulse"></span>{{ $marketOpen ? 'Phiên đang mở' : 'Phiên đã đóng' }}</span>
</x-page-head>
<p class="text-secondary small mt-n2 mb-3">
    <i class="bi bi-broadcast"></i> Nguồn: giá mô phỏng · Cập nhật lần cuối: <span class="num fw-semibold" id="market-updated">@datetime($lastUpdate)</span>
    · <span id="live-indicator">Tự cập nhật</span>
</p>

@if (! $lastUpdate || $lastUpdate->lt(now()->subMinutes(5)))
    <div class="alert alert-warning py-2 d-flex gap-2 align-items-center"><i class="bi bi-exclamation-triangle"></i> Giá chưa được cập nhật trong 5 phút gần đây. Đây không phải giá thời gian thực.</div>
@endif

@if ($tickerStocks->isNotEmpty())
    <div class="ts-ticker-bar" aria-label="Dòng chạy giá cổ phiếu">
        <div class="ts-ticker-track" style="--ts-ticker-duration: {{ max(24, $tickerStocks->count() * 2.5) }}s">
            @for ($copy = 0; $copy < 2; $copy++)
                <div class="ts-ticker-group" @if ($copy === 1) aria-hidden="true" @endif>
                    @foreach ($tickerStocks as $tStock)
                        @php
                            $tChange = $tStock->change();
                            $tArrow = $tChange > 0 ? '▲ ' : ($tChange < 0 ? '▼ ' : '');
                        @endphp
                        <a href="{{ route('market.show', $tStock->symbol) }}" class="ts-ticker-item" @if ($copy === 1) tabindex="-1" @endif>
                            <span class="ts-ticker-icon">{{ substr($tStock->symbol, 0, 1) }}</span>
                            <span class="ts-ticker-sym">{{ $tStock->symbol }}</span>
                            <span class="ts-ticker-price num" data-live="{{ $tStock->symbol }}" data-field="ticker_price">@money($tStock->last_price)</span>
                            <span class="ts-ticker-badge num {{ $tStock->priceClass() }}" data-live="{{ $tStock->symbol }}" data-field="ticker_percent">{{ $tArrow }}{{ \App\Support\Format::weight(abs($tStock->changePercent())) }}</span>
                        </a>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>
@endif

<form method="GET" class="ts-filter row g-2 align-items-end" role="search">
    <div class="col-12 col-md-5">
        <label for="q" class="form-label">Tìm mã hoặc tên</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Ví dụ: HPG, Hòa Phát">
        </div>
    </div>
    <div class="col-8 col-md-4">
        <label for="industry" class="form-label">Ngành</label>
        <select id="industry" name="industry" class="form-select" onchange="this.form.submit()">
            <option value="">Tất cả ngành</option>
            @foreach ($industries as $industry)
                <option value="{{ $industry }}" @selected(($filters['industry'] ?? '') === $industry)>{{ $industry }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-4 col-md-3 d-flex gap-2">
        <button class="btn btn-outline-secondary"><i class="bi bi-funnel"></i> Lọc</button>
        @if (array_filter($filters))
            <a href="{{ route('market.index') }}" class="btn btn-outline-secondary" title="Xóa lọc" aria-label="Xóa lọc"><i class="bi bi-x-lg"></i></a>
        @endif
    </div>
</form>

@php($showWatchCol = $canTrade || ! auth()->check())

{{-- Điện thoại: danh sách gọn, mỗi mã một dòng --}}
<div class="card d-md-none">
    <div class="list-group list-group-flush">
        @forelse ($stocks as $stock)
            @php($watching = isset($watchedStockIds[$stock->id]))
            <div class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3">
                @if ($showWatchCol)
                    @include('market._watch-button', ['stock' => $stock, 'canTrade' => $canTrade, 'watching' => $watching])
                @endif
                <a href="{{ route('market.show', $stock->symbol) }}" class="d-flex align-items-center gap-3 flex-grow-1 min-w-0 text-decoration-none text-reset">
                    <div class="min-w-0 flex-grow-1">
                        <div class="ts-symbol fs-6" data-live="{{ $stock->symbol }}" data-field="symbol">{{ $stock->symbol }}
                            @if (! $stock->isTradable())<span class="badge text-bg-warning ms-1">{{ $stock->status->label() }}</span>@endif</div>
                        <div class="small text-secondary text-truncate">{{ $stock->name }}</div>
                        <div class="small text-secondary num">KL <span data-live="{{ $stock->symbol }}" data-field="volume">@money($stock->volume)</span></div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold fs-6 num {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="last_price">@money($stock->last_price)</div>
                        <span class="ts-change-badge num {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="change_text">{{ \App\Support\Format::signed($stock->change()) }} ({{ \App\Support\Format::percent($stock->changePercent()) }})</span>
                    </div>
                </a>
            </div>
        @empty
            <x-empty icon="bi-search" text="Không tìm thấy mã nào phù hợp. Thử từ khóa khác hoặc xóa bộ lọc." />
        @endforelse
    </div>
</div>

<div class="card d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
            <tr>
                @if ($showWatchCol)
                    <th class="ts-star-col"><span class="visually-hidden">Theo dõi</span></th>
                @endif
                <th>@include('partials.sort-link', ['column' => 'symbol', 'label' => 'Mã'])</th>
                <th>Doanh nghiệp</th>
                <th class="text-end">Trần</th>
                <th class="text-end">TC</th>
                <th class="text-end">Sàn</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'last_price', 'label' => 'Giá'])</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'change', 'label' => '+/− (%)'])</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'volume', 'label' => 'Tổng KL'])</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($stocks as $stock)
                @php($watching = isset($watchedStockIds[$stock->id]))
                <tr data-href="{{ route('market.show', $stock->symbol) }}">
                    @if ($showWatchCol)
                        <td class="ts-star-col">
                            @include('market._watch-button', ['stock' => $stock, 'canTrade' => $canTrade, 'watching' => $watching])
                        </td>
                    @endif
                    <td class="ts-cell-head">
                        <a href="{{ route('market.show', $stock->symbol) }}" class="ts-symbol" data-live="{{ $stock->symbol }}" data-field="symbol">{{ $stock->symbol }}</a>
                        @if (! $stock->isTradable())<span class="badge text-bg-warning ms-1">{{ $stock->status->label() }}</span>@endif
                    </td>
                    <td class="text-secondary"><span class="d-inline-block text-truncate align-middle" style="max-width:240px" title="{{ $stock->name }}{{ $stock->industry ? ' · '.$stock->industry : '' }}">{{ $stock->name }}</span></td>
                    <td class="text-end num px-ceil" data-label="Trần">@money($stock->ceiling_price)</td>
                    <td class="text-end num px-ref" data-label="Tham chiếu">@money($stock->reference_price)</td>
                    <td class="text-end num px-floor" data-label="Sàn">@money($stock->floor_price)</td>
                    <td class="text-end num fw-semibold {{ $stock->priceClass() }}" data-label="Giá" data-live="{{ $stock->symbol }}" data-field="last_price">@money($stock->last_price)</td>
                    <td class="text-end" data-label="+/− (%)"><span class="ts-change-badge num {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="change_text">{{ \App\Support\Format::signed($stock->change()) }} ({{ \App\Support\Format::percent($stock->changePercent()) }})</span></td>
                    <td class="text-end num" data-label="Tổng KL" data-live="{{ $stock->symbol }}" data-field="volume">@money($stock->volume)</td>
                </tr>
            @empty
                <tr><td colspan="{{ $showWatchCol ? 9 : 8 }}"><x-empty icon="bi-search" text="Không tìm thấy mã nào phù hợp. Thử từ khóa khác hoặc xóa bộ lọc." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $stocks->links() }}</div>
<p class="small text-secondary mt-2">Màu giá: <span class="px-ceil fw-semibold">trần</span> · <span class="px-up fw-semibold">tăng</span> · <span class="px-ref fw-semibold">tham chiếu</span> · <span class="px-down fw-semibold">giảm</span> · <span class="px-floor fw-semibold">sàn</span>. Bấm vào một mã để xem chi tiết và đặt lệnh.</p>

@include('market._market-summary')
@endsection

@include('partials.live-prices', ['symbols' => $tickerStocks->pluck('symbol')->merge($stocks->pluck('symbol'))->unique()->values()->all()])

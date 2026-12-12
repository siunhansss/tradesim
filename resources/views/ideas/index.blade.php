@extends('layouts.app')

@section('title', 'Ý tưởng đầu tư')

@section('content')
<x-page-head title="Ý tưởng đầu tư" subtitle="Các mã cổ phiếu có giá đang tăng trong thời gian gần (dữ liệu mô phỏng, chỉ phục vụ học tập)" icon="bi-lightbulb">
    <a href="{{ route('market.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-bar-chart-line"></i> Bảng giá</a>
    <span class="ts-market-pill {{ $marketOpen ? 'open' : 'closed' }}" id="market-status" title="{{ $statusLabel }}"><span class="ts-pulse"></span>{{ $marketOpen ? 'Phiên đang mở' : 'Phiên đã đóng' }}</span>
</x-page-head>

<p class="text-secondary small mt-n2 mb-3">
    <i class="bi bi-broadcast"></i> Cập nhật lần cuối: <span class="num fw-semibold" id="market-updated">@datetime($lastUpdate)</span>
    · <span id="live-indicator">Tự cập nhật</span>
</p>

@php
    $top = $ideas->first();
    $windowLabel = match ($window) {
        '7' => '7 kỳ gần nhất',
        'session' => 'Trong phiên hôm nay',
        default => '5 kỳ gần nhất',
    };
@endphp

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <x-stat label="Mã đang tăng giá" :value="$ideas->count().' / '.$totalStocks.' mã'" value-class="px-up" :hint="'Theo tiêu chí: '.$windowLabel" />
    </div>
    <div class="col-6 col-md-4">
        <x-stat label="Tăng mạnh nhất" :value="$top ? $top['stock']->symbol.' ('.\App\Support\Format::percent($top['recent_percent']).')' : '—'" value-class="px-up" :hint="$top ? $top['stock']->name : 'Chưa có mã nào tăng'" />
    </div>
    <div class="col-6 col-md-4">
        <x-stat label="Giá hiện tại của mã đầu" :value="$top ? \App\Support\Format::money($top['stock']->last_price).' đ' : '—'" :hint="$top ? 'Mốc so sánh: '.\App\Support\Format::money($top['baseline']).' đ' : 'Chưa có dữ liệu'" />
    </div>
</div>

<ul class="nav nav-pills mb-3" aria-label="Khung thời gian lọc">
    <li class="nav-item">
        <a class="nav-link {{ $window === '5' ? 'active' : '' }}" href="{{ route('ideas.index', ['window' => '5']) }}">5 kỳ gần nhất</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $window === '7' ? 'active' : '' }}" href="{{ route('ideas.index', ['window' => '7']) }}">7 kỳ gần nhất</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $window === 'session' ? 'active' : '' }}" href="{{ route('ideas.index', ['window' => 'session']) }}">Tăng trong phiên</a>
    </li>
</ul>

@php $showWatchCol = $canTrade || ! auth()->check(); @endphp

{{-- Điện thoại --}}
<div class="card d-md-none">
    <div class="list-group list-group-flush">
        @forelse ($ideas as $idea)
            @php
                $stock = $idea['stock'];
                $watching = isset($watchedStockIds[$stock->id]);
            @endphp
            <div class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3">
                @if ($showWatchCol)
                    @include('market._watch-button', ['stock' => $stock, 'canTrade' => $canTrade, 'watching' => $watching])
                @endif
                <a href="{{ route('market.show', $stock->symbol) }}" class="d-flex align-items-center gap-3 flex-grow-1 min-w-0 text-decoration-none text-reset">
                    <div class="min-w-0 flex-grow-1">
                        <div class="ts-symbol fs-6" data-live="{{ $stock->symbol }}" data-field="symbol">{{ $stock->symbol }}</div>
                        <div class="small text-secondary text-truncate">{{ $stock->name }}</div>
                        <div class="small px-up fw-semibold num">
                            {{ $window === 'session' ? 'Phiên' : $window.' kỳ' }}: {{ \App\Support\Format::signed($idea['recent_gain']) }} ({{ \App\Support\Format::percent($idea['recent_percent']) }})
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold fs-6 num {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="last_price">@money($stock->last_price)</div>
                        <span class="ts-change-badge num {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="change_text">{{ \App\Support\Format::signed($stock->change()) }} ({{ \App\Support\Format::percent($stock->changePercent()) }})</span>
                    </div>
                </a>
            </div>
        @empty
            <x-empty icon="bi-lightbulb" text="Hiện chưa có mã cổ phiếu nào đang tăng giá trong khung thời gian này." />
        @endforelse
    </div>
</div>

{{-- Máy tính --}}
<div class="card d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
            <tr>
                @if ($showWatchCol)
                    <th class="ts-star-col"><span class="visually-hidden">Theo dõi</span></th>
                @endif
                <th>Mã</th>
                <th>Doanh nghiệp</th>
                <th>Xu hướng gần đây</th>
                <th class="text-end">Giá hiện tại</th>
                <th class="text-end">+/− Phiên</th>
                <th class="text-end">Tăng ({{ $window === 'session' ? 'phiên' : $window.' kỳ' }})</th>
                <th class="text-end"><span class="visually-hidden">Thao tác</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($ideas as $idea)
                @php
                    $stock = $idea['stock'];
                    $watching = isset($watchedStockIds[$stock->id]);
                @endphp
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
                    <td>
                        <div class="text-truncate" style="max-width:240px" title="{{ $stock->name }}">{{ $stock->name }}</div>
                        @if ($stock->industry)<div class="small text-secondary">{{ $stock->industry }}</div>@endif
                    </td>
                    <td>
                        <div class="d-inline-flex align-items-center gap-2">
                            <svg width="72" height="24" viewBox="0 0 72 24" aria-hidden="true">
                                <polyline fill="none" stroke="var(--px-up)" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" points="{{ $idea['sparkline'] }}" />
                            </svg>
                            <span class="small text-secondary num">{{ $idea['up_steps'] }}/{{ $idea['step_total'] }} nhịp tăng</span>
                        </div>
                    </td>
                    <td class="text-end num fw-semibold {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="last_price">@money($stock->last_price)</td>
                    <td class="text-end"><span class="ts-change-badge num {{ $stock->priceClass() }}" data-live="{{ $stock->symbol }}" data-field="change_text">{{ \App\Support\Format::signed($stock->change()) }} ({{ \App\Support\Format::percent($stock->changePercent()) }})</span></td>
                    <td class="text-end num fw-semibold px-up">
                        {{ \App\Support\Format::signed($idea['recent_gain']) }} ({{ \App\Support\Format::percent($idea['recent_percent']) }})
                    </td>
                    <td class="text-end">
                        <a href="{{ route('market.show', $stock->symbol) }}" class="btn btn-sm btn-outline-primary">Xem &amp; đặt lệnh</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $showWatchCol ? 8 : 7 }}"><x-empty icon="bi-lightbulb" text="Hiện chưa có mã cổ phiếu nào đang tăng giá trong khung thời gian này." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="small text-secondary mt-3">Lưu ý: Danh sách được lọc tự động từ lịch sử giá mô phỏng gần nhất chỉ để tham khảo khi thực hành, không phải khuyến nghị đầu tư tài chính.</p>
@endsection

@include('partials.live-prices', ['symbols' => $ideas->pluck('stock.symbol')->all()])

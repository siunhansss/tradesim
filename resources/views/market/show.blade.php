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
                    @foreach ([['Trần', 'ceiling_price', 'px-ceil'], ['Tham chiếu', 'reference_price', 'px-ref'], ['Sàn', 'floor_price', 'px-floor'], ['Tổng KL', 'volume', '']] as [$label, $field, $cls])
                        <div class="col-6 col-md-3">
                            <div class="ts-tile">
                                <div class="small text-secondary">{{ $label }}</div>
                                <div class="fw-bold num {{ $cls }}" data-live="{{ $stock->symbol }}" data-field="{{ $field }}">@money($stock->{$field})</div>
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

        @include('market._price-chart')
    </div>
    <div class="col-lg-4">
        <div class="ts-sticky">
            @include('market._order-ticket')
        </div>
    </div>
</div>
@endsection

@include('partials.live-prices', ['symbols' => [$stock->symbol]])

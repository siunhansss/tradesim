@extends('layouts.app')

@section('title', 'Giao dịch khớp')

@section('content')
@php
    $tone = fn ($v) => $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
    $F = \App\Support\Format::class;
    $realized = (int) $totals->realized;
@endphp
<x-page-head title="Sổ lệnh" subtitle="Lịch sử các lần khớp lệnh, phí, thuế và lãi/lỗ đã thực hiện." icon="bi-receipt">
    <a href="{{ route('market.index') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Đặt lệnh mới</a>
</x-page-head>

<div class="mb-3">@include('orders._tabs')</div>

<form method="GET" class="ts-filter row g-2 align-items-end" role="search">
    <div class="col-6 col-md-3">
        <label for="q" class="form-label">Mã</label>
        <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control text-uppercase" placeholder="VD: HPG" list="ts-symbols">
    </div>
    <div class="col-6 col-md-2">
        <label for="side" class="form-label">Chiều</label>
        <select id="side" name="side" class="form-select">
            <option value="">Mua và bán</option>
            @foreach (\App\Enums\OrderSide::cases() as $sd)
                <option value="{{ $sd->value }}" @selected(($filters['side'] ?? '') === $sd->value)>{{ $sd->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <label for="from" class="form-label">Từ ngày</label>
        <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
    </div>
    <div class="col-6 col-md-2">
        <label for="to" class="form-label">Đến ngày</label>
        <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
    </div>
    <div class="col-12 col-md-3 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Lọc</button>
        <a href="{{ route('trades.index') }}" class="btn btn-outline-secondary" title="Xóa lọc" aria-label="Xóa lọc"><i class="bi bi-x-lg"></i></a>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Số lần khớp" :value="$F::money($totals->count)" icon="bi-check2-all" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Tổng giá trị" :value="$F::money($totals->value).' đ'" icon="bi-cash-coin" tone="info" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Phí + thuế" :value="$F::money($totals->fee + $totals->tax).' đ'" icon="bi-receipt-cutoff" tone="warning" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Lãi/lỗ đã thực hiện" :value="$F::signed($realized).' đ'" icon="bi-graph-up" :tone="$realized > 0 ? 'success' : ($realized < 0 ? 'danger' : 'primary')" :value-class="$tone($realized)" /></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover ts-table-stack">
            <thead>
            <tr>
                <th>@include('partials.sort-link', ['column' => 'executed_at', 'label' => 'Thời gian'])</th>
                <th>Mã</th>
                <th>Chiều</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'quantity', 'label' => 'KL'])</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'price', 'label' => 'Giá'])</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'value', 'label' => 'Giá trị'])</th>
                <th class="text-end">Phí</th>
                <th class="text-end">Thuế</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'realized_pnl', 'label' => 'Lãi/lỗ đã TH'])</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($trades as $trade)
                <tr>
                    <td class="small text-secondary num" data-label="Thời gian"><span>@datetime($trade->executed_at, 'd/m/Y H:i:s')<div>Lệnh #{{ $trade->order_id }}</div></span></td>
                    <td class="ts-cell-head"><a href="{{ route('market.show', $trade->stock->symbol) }}" class="ts-symbol fs-6">{{ $trade->stock->symbol }}</a></td>
                    <td data-label="Chiều"><span class="badge {{ $trade->side === \App\Enums\OrderSide::Buy ? 'text-bg-success' : 'text-bg-danger' }}">{{ $trade->side->label() }}</span></td>
                    <td class="text-end num" data-label="Khối lượng">@money($trade->quantity)</td>
                    <td class="text-end num" data-label="Giá">@money($trade->price)</td>
                    <td class="text-end num fw-semibold" data-label="Giá trị">@money($trade->value)</td>
                    <td class="text-end num" data-label="Phí">@money($trade->fee)</td>
                    <td class="text-end num" data-label="Thuế">@money($trade->tax)</td>
                    <td class="text-end num fw-semibold {{ $tone($trade->realized_pnl ?? 0) }}" data-label="Lãi/lỗ đã TH">{{ $trade->realized_pnl === null ? '–' : $F::signed($trade->realized_pnl) }}</td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty icon="bi-check2-all" text="Chưa có giao dịch khớp phù hợp với bộ lọc." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-secondary">Giao dịch đã khớp được lưu vĩnh viễn, không sửa, không xóa (BR-06). Phí và thuế lưu theo tỷ lệ tại thời điểm khớp (BR-13).</div>
</div>
<div class="mt-3">{{ $trades->links() }}</div>
@endsection

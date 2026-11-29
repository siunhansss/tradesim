@extends('layouts.app')

@section('title', 'Sổ lệnh')

@section('content')
<x-page-head title="Sổ lệnh" subtitle="Theo dõi trạng thái lệnh, hủy lệnh chưa khớp." icon="bi-receipt">
    @if ($openCount > 0)
        <a href="{{ route('orders.index', ['status' => 'open']) }}" class="btn btn-outline-secondary"><span class="badge text-bg-primary">{{ $openCount }}</span> lệnh đang mở</a>
    @endif
    <a href="{{ route('market.index') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Đặt lệnh mới</a>
</x-page-head>

<div class="mb-3">@include('orders._tabs')</div>

{{-- Lọc nhanh theo trạng thái --}}
@php($current = $filters['status'] ?? '')
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach (['' => 'Tất cả', 'open' => 'Đang mở', 'filled' => 'Đã khớp', 'cancelled' => 'Đã hủy', 'rejected' => 'Bị từ chối'] as $value => $label)
        <a href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" class="ts-chip text-decoration-none {{ $current === $value ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<form method="GET" class="ts-filter row g-2 align-items-end" role="search">
    <input type="hidden" name="status" value="{{ $current }}">
    <div class="col-6 col-md-2">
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
        <label for="type" class="form-label">Loại</label>
        <select id="type" name="type" class="form-select">
            <option value="">MP và LO</option>
            @foreach (\App\Enums\OrderType::cases() as $tp)
                <option value="{{ $tp->value }}" @selected(($filters['type'] ?? '') === $tp->value)>{{ $tp->value }}</option>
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
    <div class="col-6 col-md-2 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Lọc</button>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary" title="Xóa lọc" aria-label="Xóa lọc"><i class="bi bi-x-lg"></i></a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle ts-table-stack">
            <thead>
            <tr>
                <th>@include('partials.sort-link', ['column' => 'created_at', 'label' => 'Thời gian'])</th>
                <th>Mã</th>
                <th>Chiều · Loại</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'limit_price', 'label' => 'Giá đặt'])</th>
                <th class="text-end">@include('partials.sort-link', ['column' => 'quantity', 'label' => 'KL'])</th>
                <th class="text-end">Đã khớp</th>
                <th class="text-end">Giá khớp TB</th>
                <th>@include('partials.sort-link', ['column' => 'status', 'label' => 'Trạng thái'])</th>
                <th class="text-end"><span class="visually-hidden">Thao tác</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                @php($isBuy = $order->side === \App\Enums\OrderSide::Buy)
                <tr>
                    <td class="small text-secondary num" data-label="Thời gian">
                        <span>@datetime($order->created_at, 'd/m/Y H:i:s')<div class="text-secondary">Lệnh #{{ $order->id }}</div></span>
                    </td>
                    <td class="ts-cell-head"><a href="{{ route('market.show', $order->stock->symbol) }}" class="ts-symbol fs-6">{{ $order->stock->symbol }}</a></td>
                    <td data-label="Chiều · Loại">
                        <span><span class="badge {{ $isBuy ? 'text-bg-success' : 'text-bg-danger' }}">{{ $order->side->label() }}</span> <span class="badge text-bg-secondary">{{ $order->type->value }}</span></span>
                    </td>
                    <td class="text-end num" data-label="Giá đặt">{{ $order->limit_price ? \App\Support\Format::money($order->limit_price) : 'Thị trường' }}</td>
                    <td class="text-end num" data-label="Khối lượng">@money($order->quantity)</td>
                    <td class="text-end num" data-label="Đã khớp">
                        <span>@money($order->filled_quantity)
                            @if ($order->quantity > 0 && $order->status !== \App\Enums\OrderStatus::Rejected)
                                <span class="progress mt-1 ms-auto" style="height:4px;width:70px" role="presentation"><span class="progress-bar {{ $isBuy ? 'bg-success' : 'bg-danger' }}" style="width: {{ $order->filled_quantity / $order->quantity * 100 }}%"></span></span>
                            @endif
                        </span>
                    </td>
                    <td class="text-end num" data-label="Giá khớp TB">{{ $order->filled_quantity ? \App\Support\Format::money($order->avg_fill_price) : '–' }}</td>
                    <td data-label="Trạng thái">
                        <span>
                            <span class="badge text-bg-{{ $order->status->badge() }}">{{ $order->status->label() }}</span>
                            @if ($order->reject_reason)<div class="small text-secondary text-wrap" style="max-width: 260px">{{ $order->reject_reason }}</div>@endif
                        </span>
                    </td>
                    <td class="text-end text-nowrap" data-label="">
                        @can('cancel', $order)
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel-{{ $order->id }}">
                                <i class="bi bi-x-circle"></i> {{ $order->filled_quantity > 0 ? 'Hủy phần còn lại' : 'Hủy lệnh' }}
                            </button>
                            <div class="modal fade text-start" id="cancel-{{ $order->id }}" tabindex="-1" aria-labelledby="cancel-title-{{ $order->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                                    <div class="modal-header">
                                        <h2 class="modal-title fs-5" id="cancel-title-{{ $order->id }}">Hủy lệnh #{{ $order->id }}?</h2>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                    </div>
                                    <div class="modal-body text-wrap">
                                        {{ $order->side->label() }} {{ $order->stock->symbol }}: hủy @money($order->remainingQuantity()) cp chưa khớp.
                                        @if ($order->filled_quantity > 0) Phần đã khớp (@money($order->filled_quantity) cp) được giữ nguyên trong lịch sử. @endif
                                        {{ $isBuy ? 'Tiền đang giữ' : 'Cổ phiếu đang giữ' }} sẽ được giải phóng.
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Không hủy</button>
                                        <form method="POST" action="{{ route('orders.destroy', $order) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">Hủy lệnh</button>
                                        </form>
                                    </div>
                                </div></div>
                            </div>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty icon="bi-receipt" text="Không có lệnh nào phù hợp với bộ lọc.">
                    <a href="{{ route('market.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Đặt lệnh mới</a>
                </x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection

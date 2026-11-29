@extends('layouts.app')

@section('title', 'Ví ảo')

@section('content')
@php
    $tone = fn ($v) => $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
    $F = \App\Support\Format::class;
@endphp
<x-page-head title="Ví ảo và sổ dòng tiền" subtitle="Mọi biến động tiền mô phỏng, lọc theo kỳ và loại." icon="bi-wallet2" />

<div class="row g-3 mb-3">
    <div class="col-6 col-md-4"><x-stat label="Tổng số dư hiện tại" :value="$F::money($wallet->balance).' đ'" icon="bi-wallet2" hint="đã gồm tiền đang giữ" /></div>
    <div class="col-6 col-md-4"><x-stat label="Đang giữ cho lệnh chờ" :value="$F::money($wallet->reserved).' đ'" icon="bi-lock" tone="warning" /></div>
    <div class="col-6 col-md-4"><x-stat label="Số dư khả dụng" :value="$F::money($wallet->available()).' đ'" icon="bi-cash-stack" tone="success" value-class="text-success" hint="dùng để đặt lệnh mới" /></div>
</div>

<form method="GET" class="ts-filter row g-2 align-items-end" role="search">
    <div class="col-6 col-md-3">
        <label for="from" class="form-label">Từ ngày</label>
        <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="form-control">
    </div>
    <div class="col-6 col-md-3">
        <label for="to" class="form-label">Đến ngày</label>
        <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="form-control">
    </div>
    <div class="col-12 col-md-3">
        <label for="type" class="form-label">Loại biến động</label>
        <select id="type" name="type" class="form-select">
            <option value="">Tất cả</option>
            @foreach (\App\Enums\LedgerType::cases() as $lt)
                <option value="{{ $lt->value }}" @selected(($filters['type'] ?? '') === $lt->value)>{{ $lt->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-md-3 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Xem</button>
        <a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary">Tháng này</a>
    </div>
</form>

<div class="card mb-3">
    <div class="card-body">
        <div class="row text-center g-2">
            <div class="col-6 col-md-3"><div class="small text-secondary">Số dư đầu kỳ</div><div class="fw-bold fs-6 num">@money($opening)</div></div>
            <div class="col-6 col-md-3"><div class="small text-secondary">Tiền vào</div><div class="fw-bold fs-6 num text-success">{{ $F::signed($inflow) }}</div></div>
            <div class="col-6 col-md-3"><div class="small text-secondary">Tiền ra</div><div class="fw-bold fs-6 num text-danger">{{ $F::signed($outflow) }}</div></div>
            <div class="col-6 col-md-3"><div class="small text-secondary">Số dư cuối kỳ</div><div class="fw-bold fs-6 num">@money($closing)</div></div>
        </div>
        <div class="alert {{ $balanced ? 'alert-success' : 'alert-danger' }} small mb-0 mt-3 py-2">
            <i class="bi {{ $balanced ? 'bi-check-circle' : 'bi-x-circle' }}"></i>
            {{ $balanced ? 'Khớp' : 'Lệch' }}: đầu kỳ + tiền vào + tiền ra {{ $balanced ? '=' : '≠' }} cuối kỳ
            (kỳ {{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') }}).
            Bút toán giữ và giải phóng tiền không làm đổi tổng số dư nên không tính vào tiền vào, tiền ra.
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover ts-table-stack">
            <thead>
            <tr>
                <th>Thời gian</th>
                <th>Loại</th>
                <th class="text-end">Số tiền</th>
                <th class="text-end">Số dư sau</th>
                <th class="text-end">Tiền giữ sau</th>
                <th>Tham chiếu</th>
                <th>Diễn giải</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($transactions as $tx)
                @php($reservedOnly = $tx->type->affectsReservedOnly())
                <tr @class(['text-secondary' => $reservedOnly])>
                    <td class="small num" data-label="Thời gian">@datetime($tx->created_at)</td>
                    <td class="ts-cell-head"><span class="badge {{ $reservedOnly ? 'text-bg-light' : ($tx->amount >= 0 ? 'text-bg-success' : 'text-bg-danger') }}">@if ($reservedOnly)<i class="bi bi-lock"></i> @endif{{ $tx->type->label() }}</span></td>
                    <td class="text-end num fw-semibold {{ $reservedOnly ? '' : $tone($tx->amount) }}" data-label="Số tiền">{{ $F::signed($tx->amount) }}</td>
                    <td class="text-end num" data-label="Số dư sau">@money($tx->balance_after)</td>
                    <td class="text-end num" data-label="Tiền giữ sau">@money($tx->reserved_after)</td>
                    <td data-label="Tham chiếu">
                        @if ($tx->reference_type === $orderMorph)
                            <a href="{{ route('orders.index') }}" class="text-decoration-none">Lệnh #{{ $tx->reference_id }}</a>
                        @else
                            –
                        @endif
                    </td>
                    <td class="small" data-label="Diễn giải">{{ $tx->note }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-wallet2" text="Không có biến động nào trong kỳ đã chọn." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-secondary">Sổ chỉ ghi thêm, không sửa, không xóa. Mọi số dư hiển thị tính lại được từ sổ này (BR-14).</div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection

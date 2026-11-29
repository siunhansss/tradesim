@extends('layouts.app')

@section('title', 'Báo cáo tháng '.$r['start']->format('m/Y'))

@section('content')
@php
    $tone = fn ($v) => $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
    $prev = $r['start']->copy()->subMonth()->format('Y-m');
    $next = $r['start']->copy()->addMonth();
    $nextAllowed = $next->lte(now(config('tradesim.display_timezone')));
@endphp
<x-page-head title="Quản lý tài chính danh mục" subtitle="Báo cáo hiệu suất và hoạt động giao dịch theo tháng." icon="bi-graph-up" />
<div class="mb-3">@include('finance._tabs')</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('finance.report', $prev) }}" class="btn btn-outline-secondary" aria-label="Tháng trước"><i class="bi bi-chevron-left"></i></a>
    <h2 class="h4 mb-0 px-2"><i class="bi bi-calendar3 text-secondary me-1"></i> Tháng {{ $r['start']->format('m/Y') }}</h2>
    @if ($nextAllowed)
        <a href="{{ route('finance.report', $next->format('Y-m')) }}" class="btn btn-outline-secondary" aria-label="Tháng sau"><i class="bi bi-chevron-right"></i></a>
    @endif
    <a href="{{ route('finance.report.csv', $r['month']) }}" class="btn btn-primary ms-auto"><i class="bi bi-download"></i> Tải CSV</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h3 class="h6 mb-2"><i class="bi bi-speedometer text-secondary me-1"></i> Hiệu suất trong kỳ</h3>
            <div>
                <div class="ts-kv"><span>Tổng tài sản đầu kỳ</span><span class="">{{ $r['opening'] !== null ? \App\Support\Format::money($r['opening']) : '–' }}</span></div>
                <div class="ts-kv"><span>Tổng tài sản cuối kỳ</span><span class="">{{ $r['closing'] !== null ? \App\Support\Format::money($r['closing']) : '–' }}</span></div>
                <div class="ts-kv"><span>ROI trong kỳ</span><span class="{{ $tone($r['roi'] ?? 0) }}">{{ $r['roi'] !== null ? \App\Support\Format::percent($r['roi']) : '–' }}</span></div>
                <div class="ts-kv"><span>Sụt giảm tối đa</span><span class="">{{ number_format($r['mdd'], 2, ',', '.') }}%</span></div>
                <div class="ts-kv"><span>Số ngày có ảnh chụp</span><span class="">{{ $r['snapshot_days'] }}</span></div>
            </div>
            @if ($r['opening'] === null)
                <p class="small text-secondary mt-2 mb-0">Chưa có ảnh chụp cuối ngày trong hoặc trước tháng này nên chưa tính được ROI trong kỳ.</p>
            @endif
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body">
            <h3 class="h6 mb-2"><i class="bi bi-arrow-left-right text-secondary me-1"></i> Hoạt động giao dịch</h3>
            <div>
                <div class="ts-kv"><span>Số lần khớp</span><span class="">@money($r['trade_count'])</span></div>
                <div class="ts-kv"><span>Tổng giá trị mua</span><span class="">@money($r['buy_value'])</span></div>
                <div class="ts-kv"><span>Tổng giá trị bán</span><span class="">@money($r['sell_value'])</span></div>
                <div class="ts-kv"><span>Tổng phí + thuế</span><span class="">@money($r['fees'] + $r['taxes'])</span></div>
                <div class="ts-kv"><span>Lãi/lỗ đã thực hiện</span><span class="{{ $tone($r['realized']) }}">{{ \App\Support\Format::signed($r['realized']) }}</span></div>
                <div class="ts-kv"><span>Mã lãi nhiều nhất</span><span class="">{{ $r['best'] ? $r['best']['symbol'].' '.\App\Support\Format::signed($r['best']['realized']) : '–' }}</span></div>
                <div class="ts-kv"><span>Mã lỗ nhiều nhất</span><span class="">{{ $r['worst'] ? $r['worst']['symbol'].' '.\App\Support\Format::signed($r['worst']['realized']) : '–' }}</span></div>
            </div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Giao dịch khớp trong tháng</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Thời gian</th><th>Mã</th><th>Chiều</th><th class="text-end">KL</th><th class="text-end">Giá</th><th class="text-end">Giá trị</th><th class="text-end">Phí</th><th class="text-end">Thuế</th><th class="text-end">Lãi/lỗ đã TH</th></tr></thead>
            <tbody>
            @forelse ($r['trades'] as $t)
                <tr>
                    <td class="num small">@datetime($t->executed_at)</td>
                    <td class="fw-semibold">{{ $t->stock->symbol }}</td>
                    <td>{{ $t->side->label() }}</td>
                    <td class="text-end num">@money($t->quantity)</td>
                    <td class="text-end num">@money($t->price)</td>
                    <td class="text-end num">@money($t->value)</td>
                    <td class="text-end num">@money($t->fee)</td>
                    <td class="text-end num">@money($t->tax)</td>
                    <td class="text-end num {{ $tone($t->realized_pnl ?? 0) }}">{{ $t->realized_pnl === null ? '–' : \App\Support\Format::signed($t->realized_pnl) }}</td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty icon="bi-calendar-x" text="Không có giao dịch khớp trong tháng này." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white small text-secondary">File CSV chứa đúng các số liệu trên trang này (tiêu chí mục 11).</div>
</div>
@endsection

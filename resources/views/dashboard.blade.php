@extends('layouts.app')

@section('title', 'Tổng quan')

@section('content')
@if ($user->isAdmin())
    <x-page-head :title="'Xin chào, '.$user->name" subtitle="Bạn đang đăng nhập với vai trò quản trị viên." icon="bi-speedometer2">
        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary"><i class="bi bi-speedometer2"></i> Vào trang quản trị</a>
    </x-page-head>
    <div class="row g-3 mb-4">
        @foreach ($stats as $label => $value)
            <div class="col-sm-4">
                <x-stat :label="$label" :value="\App\Support\Format::money($value)" :icon="['Người dùng' => 'bi-people', 'Mã cổ phiếu' => 'bi-building', 'Lệnh đang chờ' => 'bi-hourglass-split'][$label] ?? 'bi-circle'" />
            </div>
        @endforeach
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.stocks.index') }}" class="btn btn-outline-secondary"><i class="bi bi-building"></i> Quản lý mã cổ phiếu</a>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary"><i class="bi bi-people"></i> Quản lý người dùng</a>
        <a href="{{ route('admin.settings.edit') }}" class="btn btn-outline-secondary"><i class="bi bi-gear"></i> Cấu hình thị trường</a>
    </div>
@else
    @php
        $s = $summary;
        // Màu theo dấu: lãi xanh, lỗ đỏ.
        $tone = fn ($v) => $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
        $toneSpan = fn ($v, $suffix = '') => '<span class="'.$tone($v).'">'.\App\Support\Format::signed($v).$suffix.'</span>';
        $holdings = collect($s['rows'])->where('quantity', '>', 0);
    @endphp

    <x-page-head :title="'Xin chào, '.$user->name" subtitle="Tình hình tài sản mô phỏng của bạn hôm nay." icon="bi-house-door">
        @can('trade')
            <a href="{{ route('learn.index') }}" class="btn btn-outline-primary"><i class="bi bi-mortarboard"></i> Học tập</a>
        @endcan
        <a href="{{ route('market.index') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Đặt lệnh</a>
        <a href="{{ route('portfolio.index') }}" class="btn btn-outline-secondary"><i class="bi bi-pie-chart"></i> Danh mục</a>
    </x-page-head>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-stat label="Tổng tài sản" :value="\App\Support\Format::money($s['total_assets']).' đ'" icon="bi-wallet2"
                    :hint="'Vốn đầu tư '.\App\Support\Format::money($s['net_invested']).' đ'" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat label="Lãi/lỗ và ROI" :value="\App\Support\Format::percent($s['roi'])" :icon="$s['profit'] >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow'"
                    :tone="$s['profit'] > 0 ? 'success' : ($s['profit'] < 0 ? 'danger' : 'primary')" :value-class="$tone($s['profit'])"
                    :hint="$toneSpan($s['profit'], ' đ')" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat label="Tiền mặt" :value="\App\Support\Format::money($s['cash']).' đ'" icon="bi-cash-stack" tone="info"
                    :hint="'Khả dụng '.\App\Support\Format::money($s['available']).' · đang giữ '.\App\Support\Format::money($s['reserved'])" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat label="Giá trị cổ phiếu" :value="\App\Support\Format::money($s['stock_value']).' đ'" icon="bi-bar-chart" tone="warning"
                    :hint="'Chưa TH '.$toneSpan($s['unrealized']).' · đã TH '.$toneSpan($s['realized'])" />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-pie-chart me-1 text-secondary"></i> Cổ phiếu nắm giữ</span>
                    <a href="{{ route('portfolio.index') }}" class="small fw-semibold text-decoration-none">Xem danh mục <i class="bi bi-arrow-right"></i></a>
                </div>
                @if ($holdings->isEmpty())
                    <x-empty icon="bi-bar-chart-line" text="Chưa nắm giữ cổ phiếu nào.">
                        <a href="{{ route('market.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Đặt lệnh đầu tiên</a>
                    </x-empty>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover ts-table-stack">
                            <thead><tr><th>Mã</th><th class="text-end">KL</th><th class="text-end">Giá vốn TB</th><th class="text-end">Giá</th><th class="text-end">Lãi/lỗ chưa TH</th><th class="text-end">Tỷ trọng</th></tr></thead>
                            <tbody>
                            @foreach ($holdings as $row)
                                <tr data-href="{{ route('market.show', $row['symbol']) }}">
                                    <td class="ts-cell-head"><a href="{{ route('market.show', $row['symbol']) }}" class="ts-symbol">{{ $row['symbol'] }}</a></td>
                                    <td class="text-end num" data-label="Khối lượng">@money($row['quantity'])</td>
                                    <td class="text-end num" data-label="Giá vốn TB">@money($row['average_cost'])</td>
                                    <td class="text-end num fw-semibold {{ $row['price_class'] }}" data-label="Giá">@money($row['price'])</td>
                                    <td class="text-end num {{ $tone($row['unrealized']) }}" data-label="Lãi/lỗ chưa TH">{{ \App\Support\Format::signed($row['unrealized']) }} <span class="small">({{ \App\Support\Format::percent($row['unrealized_percent']) }})</span></td>
                                    <td class="text-end num" data-label="Tỷ trọng">{{ number_format($row['weight'], 1, ',', '.') }}%</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <div class="card-footer small text-secondary">
                    Giá vốn bình quân gồm phí mua. Lãi/lỗ chưa thực hiện tính theo giá mô phỏng gần nhất, chưa trừ phí và thuế bán (mục 6.2). Tiền mặt chiếm {{ number_format($s['cash_weight'], 1, ',', '.') }}% tổng tài sản.
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-clock-history me-1 text-secondary"></i> Biến động tiền gần nhất</span>
                    <a href="{{ route('wallet.index') }}" class="small fw-semibold text-decoration-none">Xem sổ dòng tiền <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($transactions as $tx)
                        @php($reserved = $tx->type->affectsReservedOnly())
                        <div class="list-group-item d-flex align-items-center gap-3 py-2">
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">{{ $tx->type->label() }}</div>
                                <div class="small text-secondary">@datetime($tx->created_at, 'd/m H:i')</div>
                            </div>
                            <div class="num fw-semibold {{ $reserved ? 'text-secondary' : $tone($tx->amount) }}">{{ \App\Support\Format::signed($tx->amount) }}</div>
                        </div>
                    @empty
                        <x-empty icon="bi-wallet2" text="Chưa có biến động." />
                    @endforelse
                </div>
                <div class="card-footer small text-secondary">Số màu xám là tiền giữ hoặc giải phóng cho lệnh chờ, không làm đổi tổng số dư.</div>
            </div>
        </div>
    </div>
@endif
@endsection

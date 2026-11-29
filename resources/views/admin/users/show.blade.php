@extends('layouts.app')

@section('title', 'Tài chính '.$user->email)

@section('content')
@include('admin._nav')

<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
    <h1 class="h4 mb-0 me-auto">{{ $user->name }} <span class="text-secondary fs-6">{{ $user->email }}</span></h1>
    <span class="badge text-bg-{{ $user->isActive() ? 'success' : 'danger' }}">{{ $user->status->label() }}</span>
    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Sửa tài khoản</a>
</div>
<div class="alert alert-info py-2 small">Lần xem này đã được ghi vào nhật ký kiểm toán (BR-17). Chỉ xem khi đối soát hoặc hỗ trợ người dùng.</div>

@if (! $summary)
    <div class="card"><div class="card-body text-secondary">Tài khoản chưa có ví mô phỏng.</div></div>
@else
    @php($s = $summary)
    <div class="row g-3 mb-3">
        @foreach ([
            'Tổng tài sản' => $s['total_assets'],
            'Tiền mặt' => $s['cash'],
            'Tiền đang giữ' => $s['reserved'],
            'Giá trị cổ phiếu' => $s['stock_value'],
            'Lãi/lỗ đã thực hiện' => $s['realized'],
            'Lãi/lỗ chưa thực hiện' => $s['unrealized'],
            'Vốn đầu tư ròng' => $s['net_invested'],
        ] as $label => $value)
            <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
                <div class="text-secondary small text-uppercase">{{ $label }}</div>
                <div class="fs-5 fw-semibold num">@money($value) đ</div>
            </div></div></div>
        @endforeach
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
            <div class="text-secondary small text-uppercase">ROI</div>
            <div class="fs-5 fw-semibold num">{{ \App\Support\Format::percent($s['roi']) }}</div>
            <div class="small {{ $s['realized'] + $s['unrealized'] === $s['total_assets'] - $s['net_invested'] ? 'text-success' : 'text-danger' }}">
                BR-15: {{ $s['realized'] + $s['unrealized'] === $s['total_assets'] - $s['net_invested'] ? 'khớp' : 'lệch' }}
            </div>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-body">
                    <h2 class="h6">Điều chỉnh vốn (bút toán ADJUST)</h2>
                    <p class="small text-secondary">Không sửa trực tiếp giao dịch đã khớp. Mọi điều chỉnh ghi thành bút toán có lý do và nhật ký kiểm toán; khoản điều chỉnh được tính vào vốn đầu tư ròng.</p>
                    <form method="POST" action="{{ route('admin.users.adjust', $user) }}" novalidate>
                        @csrf
                        <div class="mb-2">
                            <label for="amount" class="form-label small">Số tiền (đ, âm để giảm)</label>
                            <input id="amount" name="amount" type="number" step="1000" value="{{ old('amount') }}" class="form-control num @error('amount') is-invalid @enderror">
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-2">
                            <label for="reason" class="form-label small">Lý do</label>
                            <input id="reason" name="reason" value="{{ old('reason') }}" maxlength="255" class="form-control @error('reason') is-invalid @enderror">
                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-outline-danger btn-sm">Ghi bút toán điều chỉnh</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white fw-semibold">Nắm giữ</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Mã</th><th class="text-end">KL</th><th class="text-end">Giá vốn BQ</th><th class="text-end">Giá trị</th></tr></thead>
                        <tbody>
                        @forelse (collect($s['rows'])->where('quantity', '>', 0) as $r)
                            <tr>
                                <td class="num fw-semibold">{{ $r['symbol'] }}</td>
                                <td class="text-end num">@money($r['quantity'])</td>
                                <td class="text-end num">{{ number_format($r['average_cost'], 2, ',', '.') }}</td>
                                <td class="text-end num">@money($r['value'])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-3">Không nắm giữ mã nào.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Sổ tiền gần nhất</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Thời gian</th><th>Loại</th><th class="text-end">Số tiền</th><th class="text-end">Số dư sau</th><th>Ghi chú</th></tr></thead>
                        <tbody>
                        @forelse ($ledger as $t)
                            <tr>
                                <td class="num small">@datetime($t->created_at)</td>
                                <td class="small">{{ $t->type->label() }}</td>
                                <td class="text-end num">{{ \App\Support\Format::signed($t->amount) }}</td>
                                <td class="text-end num">@money($t->balance_after)</td>
                                <td class="small">{{ $t->note }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-3">Chưa có bút toán.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Lệnh gần nhất</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>#</th><th>Mã</th><th>Chiều</th><th>Loại</th><th class="text-end">KL</th><th class="text-end">Đã khớp</th><th>Trạng thái</th></tr></thead>
                        <tbody>
                        @forelse ($orders as $o)
                            <tr>
                                <td class="num small">{{ $o->id }}</td>
                                <td class="num">{{ $o->stock->symbol }}</td>
                                <td>{{ $o->side->label() }}</td>
                                <td>{{ $o->type->value }}</td>
                                <td class="text-end num">@money($o->quantity)</td>
                                <td class="text-end num">@money($o->filled_quantity)</td>
                                <td><span class="badge text-bg-{{ $o->status->badge() }}">{{ $o->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-secondary py-3">Chưa có lệnh.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card">
                <div class="card-header bg-white fw-semibold">Giao dịch khớp gần nhất</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Thời gian</th><th>Mã</th><th>Chiều</th><th class="text-end">KL</th><th class="text-end">Giá</th><th class="text-end">Phí</th><th class="text-end">Thuế</th></tr></thead>
                        <tbody>
                        @forelse ($trades as $t)
                            <tr>
                                <td class="num small">@datetime($t->executed_at)</td>
                                <td class="num">{{ $t->stock->symbol }}</td>
                                <td>{{ $t->side->label() }}</td>
                                <td class="text-end num">@money($t->quantity)</td>
                                <td class="text-end num">@money($t->price)</td>
                                <td class="text-end num">@money($t->fee)</td>
                                <td class="text-end num">@money($t->tax)</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-secondary py-3">Chưa có giao dịch khớp.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

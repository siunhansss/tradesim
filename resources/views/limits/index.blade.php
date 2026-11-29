@extends('layouts.app')

@section('title', 'Giới hạn tỷ trọng')

@section('content')
<x-page-head title="Giới hạn tỷ trọng" icon="bi-sliders" />
<p class="text-secondary small mb-3">
    Đặt tỷ trọng tối đa của một mã trên tổng tài sản. Khi lệnh mua làm vượt ngưỡng (ước tính sau khi khớp toàn bộ),
    hệ thống cảnh báo và yêu cầu bạn xác nhận trước khi gửi lệnh. Ngưỡng riêng của một mã được ưu tiên hơn ngưỡng chung.
</p>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Đặt hoặc sửa ngưỡng</h2>
                <form method="POST" action="{{ route('limits.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="stock_id" class="form-label">Áp dụng cho</label>
                        <select id="stock_id" name="stock_id" class="form-select @error('stock_id') is-invalid @enderror">
                            <option value="">Mọi mã (ngưỡng chung)</option>
                            @foreach ($stocks as $stock)
                                <option value="{{ $stock->id }}" @selected((string) old('stock_id') === (string) $stock->id)>{{ $stock->symbol }} – {{ $stock->name }}</option>
                            @endforeach
                        </select>
                        @error('stock_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="max_weight" class="form-label">Tỷ trọng tối đa (%)</label>
                        <input id="max_weight" name="max_weight" inputmode="decimal" value="{{ old('max_weight', '40') }}" class="form-control num @error('max_weight') is-invalid @enderror">
                        <div class="form-text">Từ 1 đến 100. Ví dụ 40 nghĩa là một mã không quá 40% tổng tài sản.</div>
                        @error('max_weight')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Lưu ngưỡng</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                    <tr><th>Áp dụng cho</th><th class="text-end">Ngưỡng</th><th class="text-end">Tỷ trọng hiện tại</th><th class="text-end">Thao tác</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($limits as $limit)
                        @php($current = $limit->stock_id ? (float) ($weights[$limit->stock_id] ?? 0) : null)
                        <tr>
                            <td>
                                @if ($limit->stock)
                                    <a href="{{ route('market.show', $limit->stock->symbol) }}" class="fw-bold text-decoration-none num">{{ $limit->stock->symbol }}</a>
                                    <span class="small text-secondary">{{ $limit->stock->name }}</span>
                                @else
                                    <span class="fw-semibold">Mọi mã</span> <span class="badge text-bg-light border">ngưỡng chung</span>
                                @endif
                            </td>
                            <td class="text-end num">{{ \App\Support\Format::weight((float) $limit->max_weight) }}</td>
                            <td class="text-end num {{ $current !== null && $current > (float) $limit->max_weight ? 'text-danger fw-semibold' : '' }}">
                                {{ $current === null ? '—' : \App\Support\Format::weight($current) }}
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('limits.destroy', $limit) }}" class="d-inline" data-confirm="Xóa ngưỡng tỷ trọng này?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-5">Chưa đặt ngưỡng tỷ trọng nào.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <p class="small text-secondary mt-2">Tỷ trọng = giá trị của mã / tổng tài sản × 100% (mục 6.2), định giá theo giá khớp gần nhất.</p>
    </div>
</div>
@endsection

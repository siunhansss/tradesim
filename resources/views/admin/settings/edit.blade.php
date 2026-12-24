@extends('layouts.app')

@section('title', 'Cấu hình thị trường')

@section('content')
@include('admin._nav')

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h1 class="h5 mb-3">Cấu hình thị trường mô phỏng</h1>
                <form method="POST" action="{{ route('admin.settings.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="alert alert-light border py-2 small mb-3">Hiện tại: <strong>{{ $statusLabel }}</strong></div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="market_mode" class="form-label">Trạng thái phiên</label>
                            <select id="market_mode" name="market_mode" class="form-select @error('market_mode') is-invalid @enderror">
                                @foreach (\App\Models\MarketSetting::MODES as $mode => $label)
                                    <option value="{{ $mode }}" @selected(old('market_mode', $values['market_mode']) === $mode)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Ngoài phiên, lệnh mới bị từ chối và Price Engine không cập nhật giá (BR-04). Chọn “Mở thủ công” khi demo ngoài giờ.</div>
                            @error('market_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="trading_sessions" class="form-label">Lịch phiên (T2–T6, giờ VN)</label>
                            <input id="trading_sessions" name="trading_sessions" value="{{ old('trading_sessions', $values['trading_sessions']) }}" class="form-control num @error('trading_sessions') is-invalid @enderror">
                            <div class="form-text">Mặc định 09:00-11:30,13:00-14:45 (mục 6.2).</div>
                            @error('trading_sessions')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="price_interval_seconds" class="form-label">Chu kỳ cập nhật giá (giây)</label>
                            <input id="price_interval_seconds" name="price_interval_seconds" type="number" min="5" value="{{ old('price_interval_seconds', $values['price_interval_seconds']) }}" class="form-control num @error('price_interval_seconds') is-invalid @enderror">
                            <div class="form-text">Mặc định 30 giây; khi demo có thể giảm còn 5 giây.</div>
                            @error('price_interval_seconds')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="snapshot_time" class="form-label">Giờ chụp ảnh danh mục</label>
                            <input id="snapshot_time" name="snapshot_time" type="time" value="{{ old('snapshot_time', $values['snapshot_time']) }}" class="form-control num @error('snapshot_time') is-invalid @enderror">
                            <div class="form-text">Mỗi ngày giao dịch, sau khi chốt giá đóng cửa. Mặc định 15:05.</div>
                            @error('snapshot_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="fee_percent" class="form-label">Phí giao dịch (%)</label>
                            <input id="fee_percent" name="fee_percent" inputmode="decimal" value="{{ old('fee_percent', $values['fee_percent']) }}" class="form-control num @error('fee_percent') is-invalid @enderror">
                            <div class="form-text">Áp dụng cho cả mua và bán. Ví dụ 0,15.</div>
                            @error('fee_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="tax_percent" class="form-label">Thuế bán mô phỏng (%)</label>
                            <input id="tax_percent" name="tax_percent" inputmode="decimal" value="{{ old('tax_percent', $values['tax_percent']) }}" class="form-control num @error('tax_percent') is-invalid @enderror">
                            <div class="form-text">Ví dụ 0,1. Nhập 0 để tắt.</div>
                            @error('tax_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="initial_capital" class="form-label">Vốn khởi tạo (đ)</label>
                            <input id="initial_capital" name="initial_capital" type="number" step="1000" value="{{ old('initial_capital', $values['initial_capital']) }}" class="form-control num @error('initial_capital') is-invalid @enderror">
                            <div class="form-text">Chỉ áp dụng cho tài khoản đăng ký sau khi lưu.</div>
                            @error('initial_capital')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="max_fill_per_tick" class="form-label">Khớp tối đa mỗi lần (cp)</label>
                            <input id="max_fill_per_tick" name="max_fill_per_tick" type="number" step="100" value="{{ old('max_fill_per_tick', $values['max_fill_per_tick']) }}" class="form-control num @error('max_fill_per_tick') is-invalid @enderror">
                            <div class="form-text">Khối lượng tối đa một lệnh LO được khớp mỗi lần cập nhật giá.</div>
                            @error('max_fill_per_tick')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="volatility_percent" class="form-label">Biên dao động giá mỗi lần (%)</label>
                            <input id="volatility_percent" name="volatility_percent" inputmode="decimal" value="{{ old('volatility_percent', $values['volatility_percent']) }}" class="form-control num @error('volatility_percent') is-invalid @enderror">
                            <div class="form-text">Từ 0,1 đến 7.</div>
                            @error('volatility_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <p class="small text-secondary mt-3 mb-0">Mọi thay đổi được ghi vào nhật ký kiểm toán. Phí và thuế đã áp dụng cho giao dịch cũ không thay đổi (BR-13).</p>
                    <button type="submit" class="btn btn-primary mt-3">Lưu cấu hình</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6">Cập nhật giá ngay</h2>
                <p class="small text-secondary">Chạy Price Engine một lần và khớp các lệnh LO thỏa điều kiện, không cần chờ lịch {{ $values['price_interval_seconds'] }} giây.</p>
                <form method="POST" action="{{ route('admin.prices.run') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Chạy cập nhật giá</button>
                </form>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6">Chốt phiên</h2>
                <p class="small text-secondary">Hủy mọi lệnh LO còn mở và giải phóng tài sản đang giữ. Lấy giá hiện tại làm giá tham chiếu, tính lại trần/sàn. Tự chạy khi kết thúc phiên cuối trong ngày ({{ \App\Models\MarketSetting::closeTime() ?? 'chưa có lịch' }}, T2–T6).</p>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#close-session">Chốt phiên ngay</button>
                <div class="modal fade" id="close-session" tabindex="-1" aria-labelledby="close-session-title" aria-hidden="true">
                    <div class="modal-dialog"><div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="close-session-title">Chốt phiên ngay?</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                        </div>
                        <div class="modal-body">Mọi lệnh LO đang chờ của tất cả nhà đầu tư sẽ bị hủy phần chưa khớp. Giá trần, sàn của phiên sau tính theo giá hiện tại.</div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Không</button>
                            <form method="POST" action="{{ route('admin.session.close') }}">
                                @csrf
                                <button type="submit" class="btn btn-danger">Chốt phiên</button>
                            </form>
                        </div>
                    </div></div>
                </div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Lịch sử phiên</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Ngày</th><th>Trạng thái</th><th>Mở – chốt</th><th class="text-end">Lần cập nhật giá</th></tr></thead>
                    <tbody>
                    @forelse ($sessions as $session)
                        <tr>
                            <td class="num small">{{ $session->trading_date->format('d/m/Y') }}@if ($session->is_manual) <span class="badge text-bg-secondary">thủ công</span>@endif</td>
                            <td><span class="badge text-bg-{{ $session->status === 'open' ? 'success' : 'secondary' }}">{{ ['open' => 'Đang mở', 'closed' => 'Đã chốt'][$session->status] ?? 'Chưa mở' }}</span></td>
                            <td class="num small">{{ $session->opened_at ? \App\Support\Format::datetime($session->opened_at, 'H:i') : '–' }} – {{ $session->closed_at ? \App\Support\Format::datetime($session->closed_at, 'H:i') : '…' }}</td>
                            <td class="num small text-end">@money($session->price_ticks)</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-3">Chưa có phiên nào được ghi nhận.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Tác vụ nền gần nhất</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Bắt đầu</th><th>Kết quả</th><th>Chi tiết</th></tr></thead>
                    <tbody>
                    @forelse ($jobs as $job)
                        <tr>
                            <td class="num small">@datetime($job->started_at)</td>
                            <td><span class="badge text-bg-{{ ['ok' => 'success', 'skipped' => 'secondary', 'failed' => 'danger'][$job->status] ?? 'warning' }}">{{ $job->status }}</span></td>
                            <td class="small">
                                @if ($job->status === 'ok' && $job->job === 'tradesim:close-session')
                                    Chốt phiên · hủy {{ $job->details['cancelled'] ?? 0 }} lệnh · {{ $job->details['stocks'] ?? 0 }} mã
                                @elseif ($job->status === 'ok')
                                    {{ $job->details['updated'] ?? 0 }} mã · {{ $job->details['fills'] ?? 0 }} lần khớp
                                @elseif ($job->status === 'skipped')
                                    {{ $job->details['reason'] ?? '' }}
                                @else
                                    {{ $job->error ?? implode('; ', $job->details['errors'] ?? []) }}
                                @endif
                                <span class="text-secondary">· {{ $job->details['actor'] ?? '' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-secondary py-3">Chưa có lần chạy nào.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

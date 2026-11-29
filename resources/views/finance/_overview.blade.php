{{--
    Tổng quan tài sản (quy trình 5.9a, FR-17, FR-21): tiền mặt, tiền giữ, khả dụng, giá trị cổ phiếu, lãi/lỗ,
    phân bổ theo mã và tiền mặt, kèm nguồn và thời điểm của giá định giá (BR-18). Biến: $summary, $tone.
--}}
@php($s = $summary)
@php($open = collect($s['rows'])->where('quantity', '>', 0))
@php($balanced = $s['realized'] + $s['unrealized'] === $s['total_assets'] - $s['net_invested'])

<div class="row g-3 mb-3">
    @foreach ([
        ['Tiền mặt', $s['cash'], 'đã gồm tiền đang giữ'],
        ['Tiền đang giữ', $s['reserved'], 'cho lệnh mua chờ khớp'],
        ['Số dư khả dụng', $s['available'], 'đặt lệnh mới được'],
        ['Giá trị cổ phiếu', $s['stock_value'], 'theo giá định giá'],
    ] as [$label, $value, $hint])
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
            <div class="text-secondary small text-uppercase">{{ $label }}</div>
            <div class="fs-5 fw-semibold num">@money($value) đ</div>
            <div class="small text-secondary">{{ $hint }}</div>
        </div></div></div>
    @endforeach
    <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
        <div class="text-secondary small text-uppercase">Lãi/lỗ đã thực hiện</div>
        <div class="fs-5 fw-semibold num {{ $tone($s['realized']) }}">{{ \App\Support\Format::signed($s['realized']) }} đ</div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
        <div class="text-secondary small text-uppercase">Lãi/lỗ chưa thực hiện</div>
        <div class="fs-5 fw-semibold num {{ $tone($s['unrealized']) }}">{{ \App\Support\Format::signed($s['unrealized']) }} đ</div>
        <div class="small text-secondary">chưa trừ phí, thuế bán dự kiến</div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
        <div class="text-secondary small text-uppercase">Vốn đầu tư ròng</div>
        <div class="fs-5 fw-semibold num">@money($s['net_invested']) đ</div>
        <div class="small {{ $balanced ? 'text-success' : 'text-danger' }}">Kiểm tra BR-15: {{ $balanced ? 'khớp 0 đồng' : 'lệch' }}</div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
        <div class="text-secondary small text-uppercase">Giá trị thanh lý ước tính</div>
        <div class="fs-5 fw-semibold num">@money($s['liquidation_value']) đ</div>
        <div class="small text-secondary">sau phí, thuế bán; không dùng tính ROI</div>
    </div></div></div>
</div>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Phân bổ tài sản</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light">
            <tr><th>Tài sản</th><th class="text-end">KL</th><th class="text-end">Giá định giá</th><th>Nguồn · thời điểm giá</th><th class="text-end">Giá trị</th><th class="text-end">Tỷ trọng</th></tr>
            </thead>
            <tbody>
            @foreach ($open as $r)
                <tr>
                    <td><a href="{{ route('market.show', $r['symbol']) }}" class="fw-semibold num text-decoration-none">{{ $r['symbol'] }}</a></td>
                    <td class="text-end num">@money($r['quantity'])</td>
                    <td class="text-end num">@money($r['price'])</td>
                    <td class="small">
                        {{ $r['price_source'] }} · <span class="num">@datetime($r['price_at'])</span>
                        @if ($r['stale'])<span class="badge text-bg-warning">Giá cũ</span>@endif
                    </td>
                    <td class="text-end num">@money($r['value'])</td>
                    <td class="text-end num">{{ \App\Support\Format::weight($r['weight']) }}</td>
                </tr>
            @endforeach
            <tr>
                <td class="fw-semibold">Tiền mặt</td>
                <td></td><td></td><td class="small text-secondary">Ví mô phỏng</td>
                <td class="text-end num">@money($s['cash'])</td>
                <td class="text-end num">{{ \App\Support\Format::weight($s['cash_weight']) }}</td>
            </tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white small text-secondary">
        Giá định giá: giá khớp mô phỏng gần nhất trong phiên; ngoài phiên là giá đóng cửa (mục 6.2).
        Tỷ trọng = giá trị / tổng tài sản. <a href="{{ route('limits.index') }}">Đặt giới hạn tỷ trọng</a>
    </div>
</div>

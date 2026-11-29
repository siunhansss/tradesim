{{--
    Tổng quan tài sản (quy trình 5.9a, FR-17, FR-21): tiền mặt, tiền giữ, khả dụng, giá trị cổ phiếu, lãi/lỗ,
    phân bổ theo mã và tiền mặt, kèm nguồn và thời điểm của giá định giá (BR-18). Biến: $summary, $tone.
--}}
@php($s = $summary)
@php($open = collect($s['rows'])->where('quantity', '>', 0))
@php($balanced = $s['realized'] + $s['unrealized'] === $s['total_assets'] - $s['net_invested'])
@php($F = \App\Support\Format::class)

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Tiền mặt" :value="$F::money($s['cash']).' đ'" icon="bi-cash-stack" tone="info" hint="đã gồm tiền đang giữ" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Tiền đang giữ" :value="$F::money($s['reserved']).' đ'" icon="bi-lock" tone="warning" hint="cho lệnh mua chờ khớp" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Số dư khả dụng" :value="$F::money($s['available']).' đ'" icon="bi-unlock" tone="success" hint="đặt lệnh mới được" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Giá trị cổ phiếu" :value="$F::money($s['stock_value']).' đ'" icon="bi-bar-chart" hint="theo giá định giá" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Lãi/lỗ đã thực hiện" :value="$F::signed($s['realized']).' đ'" icon="bi-check2-circle" :tone="$s['realized'] > 0 ? 'success' : ($s['realized'] < 0 ? 'danger' : 'primary')" :value-class="$tone($s['realized'])" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Lãi/lỗ chưa thực hiện" :value="$F::signed($s['unrealized']).' đ'" icon="bi-hourglass-split" :tone="$s['unrealized'] > 0 ? 'success' : ($s['unrealized'] < 0 ? 'danger' : 'primary')" :value-class="$tone($s['unrealized'])" hint="chưa trừ phí, thuế bán dự kiến" /></div>
    <div class="col-6 col-lg-3">
        <x-stat label="Vốn đầu tư ròng" :value="$F::money($s['net_invested']).' đ'" icon="bi-bank" :hint="'<span class='.($balanced ? 'text-success' : 'text-danger').'>Kiểm tra BR-15: '.($balanced ? 'khớp 0 đồng' : 'lệch').'</span>'" />
    </div>
    <div class="col-6 col-lg-3"><x-stat label="Giá trị thanh lý ước tính" :value="$F::money($s['liquidation_value']).' đ'" icon="bi-calculator" tone="info" hint="sau phí, thuế bán; không dùng tính ROI" /></div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-pie-chart me-1 text-secondary"></i> Phân bổ tài sản</div>
    <div class="table-responsive">
        <table class="table ts-table-stack">
            <thead>
            <tr><th>Tài sản</th><th class="text-end">KL</th><th class="text-end">Giá định giá</th><th>Nguồn · thời điểm giá</th><th class="text-end">Giá trị</th><th class="text-end">Tỷ trọng</th></tr>
            </thead>
            <tbody>
            @foreach ($open as $r)
                <tr>
                    <td class="ts-cell-head"><a href="{{ route('market.show', $r['symbol']) }}" class="ts-symbol">{{ $r['symbol'] }}</a></td>
                    <td class="text-end num" data-label="Khối lượng">@money($r['quantity'])</td>
                    <td class="text-end num" data-label="Giá định giá">@money($r['price'])</td>
                    <td class="small" data-label="Nguồn giá">
                        <span>{{ $r['price_source'] }} · <span class="num">@datetime($r['price_at'])</span>
                        @if ($r['stale'])<span class="badge text-bg-warning">Giá cũ</span>@endif</span>
                    </td>
                    <td class="text-end num fw-semibold" data-label="Giá trị">@money($r['value'])</td>
                    <td class="text-end num" data-label="Tỷ trọng">{{ $F::weight($r['weight']) }}</td>
                </tr>
            @endforeach
            <tr>
                <td class="ts-cell-head fw-semibold"><i class="bi bi-cash-stack text-secondary"></i> Tiền mặt</td>
                <td class="d-none d-md-table-cell"></td><td class="d-none d-md-table-cell"></td>
                <td class="small text-secondary" data-label="Nguồn">Ví mô phỏng</td>
                <td class="text-end num fw-semibold" data-label="Giá trị">@money($s['cash'])</td>
                <td class="text-end num" data-label="Tỷ trọng">{{ $F::weight($s['cash_weight']) }}</td>
            </tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-secondary">
        Giá định giá: giá khớp mô phỏng gần nhất trong phiên; ngoài phiên là giá đóng cửa (mục 6.2).
        Tỷ trọng = giá trị / tổng tài sản. <a href="{{ route('limits.index') }}">Đặt giới hạn tỷ trọng</a>
    </div>
</div>

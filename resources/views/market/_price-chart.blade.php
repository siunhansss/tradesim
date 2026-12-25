@push('styles')
<link rel="stylesheet" href="{{ asset('css/price-chart.css') }}?v={{ filemtime(public_path('css/price-chart.css')) }}">
@endpush

<section class="card mb-3 ts-price" aria-labelledby="price-heading">
    <div class="card-header ts-price-toolbar">
        <h2 class="h6 m-0" id="price-heading">Diễn biến giá</h2>
        <div class="ts-price-modes" role="group" aria-label="Loại biểu đồ">
            <button type="button" data-mode="line" aria-pressed="true">
                <svg viewBox="0 0 18 18" aria-hidden="true"><path d="M2 14 7 8 10 11 16 4"/></svg>
                Đường
            </button>
            <button type="button" data-mode="candle" aria-pressed="false">
                <svg viewBox="0 0 18 18" aria-hidden="true"><path d="M5 5V2m0 10v4m8-8V4m0 10v2M3 5h4v7H3zM11 8h4v6h-4z"/></svg>
                Nến Nhật
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="ts-price-tools">
            <span class="small text-secondary" id="live-indicator">{{ $marketOpen ? 'Tự cập nhật mỗi '.\App\Models\MarketSetting::priceIntervalSeconds().' giây' : 'Phiên đã đóng' }}</span>
            <label id="frame-selector" hidden>Khung nến
                <select id="price-frame" aria-label="Khung thời gian mỗi nến">
                    <option value="60">1 phút</option>
                    <option value="300">5 phút</option>
                    <option value="900">15 phút</option>
                    <option value="3600">1 giờ</option>
                    <option value="86400">1 ngày</option>
                    <option value="604800">1 tuần</option>
                </select>
            </label>
        </div>
        <div class="ts-price-readout num" id="price-readout"></div>
        <svg id="priceChart" role="img" tabindex="0" data-symbol="{{ $stock->symbol }}"
            data-limit="{{ $chartLimit }}" data-reference="{{ $stock->reference_price }}"
            aria-label="Biểu đồ giá {{ $stock->symbol }}" aria-describedby="price-readout chart-guide"></svg>
        <p class="ts-price-note" id="chart-note" hidden></p>
        <div class="ts-price-legend">
            <span class="ts-price-ref">Tham chiếu <strong class="num" data-live="{{ $stock->symbol }}" data-field="reference_price">@money($stock->reference_price)</strong></span>
            <span id="price-count"></span>
            <span id="candle-key" hidden><span class="px-up">▲ Tăng</span> · <span class="px-down">▼ Giảm</span></span>
        </div>
        <p class="small text-secondary mt-2 mb-0" id="chart-guide">Chạm, rê chuột hoặc dùng phím ← → để xem giá từng mốc. Giờ Việt Nam, đơn vị đồng.</p>
        <p class="small text-secondary pt-2 mt-2 border-top mb-0">
            <i class="bi bi-broadcast"></i> Nguồn <strong data-live="{{ $stock->symbol }}" data-field="price_source">{{ $stock->price_source }}</strong>
            · Cập nhật <span class="num" data-live="{{ $stock->symbol }}" data-field="price_at_text">@datetime($stock->last_price_at)</span>
            · Bước giá <span class="num" data-live="{{ $stock->symbol }}" data-field="tick_size">@money(\App\Models\Stock::tickSize($stock->last_price))</span> đ
        </p>
        <div id="price-stale" class="alert alert-warning py-2 small mt-2 mb-0" @if (! $stock->isStale($marketOpen)) hidden @endif>
            @if ($stock->isStale($marketOpen)) Giá của {{ $stock->symbol }} đã cũ. Kiểm tra thời gian cập nhật gần nhất. @endif
        </div>
    </div>
</section>

@push('scripts')
<script id="price-samples" type="application/json">@json($chartSamples)</script>
<script type="module" src="{{ asset('js/price-chart.js') }}?v={{ filemtime(public_path('js/price-chart.js')) }}"></script>
@endpush

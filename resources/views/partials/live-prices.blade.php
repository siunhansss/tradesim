{{--
    Bảng giá tự cập nhật không cần tải lại trang (FR-25, quy trình 5.6 bước 5).
    Theo phương án dự phòng ở mục 10.4 của đặc tả: hỏi giá mới định kỳ qua JSON thay cho WebSocket (Reverb).
    Biến: $symbols (list<string>) – các mã đang hiển thị. Phần tử cập nhật có data-live="MÃ" data-field="...".
--}}
@push('scripts')
<script>
    (function () {
        const symbols = @json(array_values($symbols));
        if (! symbols.length) return;
        const url = @json(route('market.live')) + '?symbols=' + encodeURIComponent(symbols.join(','));
        const chart = document.getElementById('priceChart');
        let interval = {{ \App\Models\MarketSetting::priceIntervalSeconds() * 1000 }};
        const classes = ['px-ceil', 'px-up', 'px-ref', 'px-down', 'px-floor'];
        const fmt = (n) => Number(n).toLocaleString('vi-VN');
        const indicator = document.getElementById('live-indicator');
        let requestId = 0;

        function apply(stock) {
            const arrow = stock.change > 0 ? '▲ ' : (stock.change < 0 ? '▼ ' : '');
            document.querySelectorAll('[data-live="' + stock.symbol + '"]').forEach((el) => {
                const field = el.dataset.field;
                const text = {
                    last_price: fmt(stock.last_price),
                    reference_price: fmt(stock.reference_price),
                    ceiling_price: fmt(stock.ceiling_price),
                    floor_price: fmt(stock.floor_price),
                    tick_size: fmt(stock.tick_size),
                    ticker_price: fmt(stock.last_price),
                    change_text: stock.change_text,
                    ticker_percent: stock.percent_text !== undefined ? (arrow + stock.percent_text) : undefined,
                    volume: fmt(stock.volume),
                    price_source: stock.price_source,
                    price_at_text: stock.price_at_text,
                }[field];
                if (text !== undefined && el.textContent.trim() !== text) {
                    el.textContent = text;
                    el.classList.add('live-flash');
                    setTimeout(() => el.classList.remove('live-flash'), 800);
                }
                if (['last_price', 'change_text', 'ticker_percent'].includes(field)) {
                    el.classList.remove(...classes);
                    el.classList.add(stock.price_class);
                }
            });
            document.dispatchEvent(new CustomEvent('ts:quote', { detail: stock }));
        }

        async function poll() {
            if (document.hidden) return;
            const id = ++requestId;
            try {
                const endpoint = chart?.dataset.symbol === symbols[0] && symbols.length === 1
                    ? url + '&chart_since=' + (chart.dataset.since || '0')
                    : url;
                const res = await fetch(endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (! res.ok) throw new Error(res.status);
                const data = await res.json();
                if (id !== requestId) return;
                const next = Number(data.interval_seconds) * 1000;
                if (Number.isFinite(next) && next >= 5000 && next !== interval) {
                    clearInterval(timer);
                    interval = next;
                    timer = setInterval(poll, interval);
                }
                data.stocks.forEach(apply);
                const updated = document.getElementById('market-updated');
                if (updated && data.updated_at_text) updated.textContent = data.updated_at_text;
                const status = document.getElementById('market-status');
                if (status) {
                    status.innerHTML = '<span class="ts-pulse"></span>' + (data.open ? 'Phiên đang mở' : 'Phiên đã đóng');
                    status.className = 'ts-market-pill ' + (data.open ? 'open' : 'closed');
                }
                if (indicator) indicator.textContent = data.open === false
                    ? 'Phiên đã đóng'
                    : 'Tự cập nhật mỗi ' + Math.round(interval / 1000) + ' giây';
            } catch (e) {
                if (id === requestId && indicator) indicator.textContent = 'Mất kết nối cập nhật giá, đang thử lại…';
            }
        }

        let timer = setInterval(poll, interval);
        document.addEventListener('visibilitychange', () => { if (! document.hidden) poll(); });
    })();
</script>
@endpush

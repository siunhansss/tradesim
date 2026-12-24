{{-- Phiếu đặt lệnh (FR-06, FR-07). Biến: $stock, $canTrade, $wallet, $holding, $marketOpen, $feeRate, $taxRate --}}
<div class="card" id="ticket-card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-cart-plus me-1 text-secondary"></i> Đặt lệnh {{ $stock->symbol }}</span>
        <span class="ts-market-pill {{ $marketOpen ? 'open' : 'closed' }}" style="font-size:.72rem;padding:3px 9px"><span class="ts-pulse"></span>{{ $marketOpen ? 'Đang mở' : 'Đóng' }}</span>
    </div>
    <div class="card-body">
        @guest
            <x-empty icon="bi-person-lock" text="Đăng nhập để đặt lệnh mô phỏng. Tài khoản mới được cấp vốn ảo một lần.">
                <div class="d-grid gap-2 mt-2">
                    <a href="{{ route('login') }}" class="btn btn-primary">Đăng nhập</a>
                    <a href="{{ route('register') }}" class="btn btn-outline-secondary">Đăng ký miễn phí</a>
                </div>
            </x-empty>
        @else
            @if (! $canTrade)
                <p class="small text-secondary mb-0"><i class="bi bi-info-circle"></i> Tài khoản quản trị hoặc tài khoản đang bị khóa không được đặt lệnh.</p>
            @else
                @if (! $marketOpen)
                    <div class="alert alert-warning py-2 small"><i class="bi bi-moon"></i> Phiên mô phỏng đang đóng. Lệnh mới sẽ bị từ chối.</div>
                @elseif (! $stock->isTradable())
                    <div class="alert alert-warning py-2 small"><i class="bi bi-pause-circle"></i> Mã {{ $stock->symbol }} đang ngừng giao dịch.</div>
                @endif

                @php($side = old('side', request('side') === 'sell' ? 'sell' : 'buy'))
                @php($type = old('type', 'LO'))
                <form method="POST" action="{{ route('orders.store') }}" id="order-ticket" novalidate>
                    @csrf
                    <input type="hidden" name="stock_id" value="{{ $stock->id }}">
                    @php($allocationWarning = session('allocation_warning'))
                    {{-- Mã yêu cầu mới cho mỗi lần mở phiếu; gửi lại cùng mã không tạo lệnh trùng (BR-08).
                         Khi cần xác nhận vượt tỷ trọng thì giữ mã cũ vì lệnh chưa được tạo. --}}
                    <input type="hidden" name="request_key" value="{{ $allocationWarning ? old('request_key') : (string) \Illuminate\Support\Str::uuid() }}">

                    @if ($allocationWarning)
                        <div class="alert alert-warning small" role="alert" id="allocation-warning">
                            <strong><i class="bi bi-exclamation-triangle"></i> Vượt ngưỡng tỷ trọng.</strong>
                            Sau khi lệnh khớp toàn bộ, {{ $stock->symbol }} chiếm khoảng
                            <span class="num fw-semibold">{{ \App\Support\Format::weight($allocationWarning['weight']) }}</span> tổng tài sản,
                            vượt ngưỡng <span class="num fw-semibold">{{ \App\Support\Format::weight($allocationWarning['limit']) }}</span> bạn đã đặt.
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="confirm_over_limit" value="1" id="confirm_over_limit" required>
                                <label class="form-check-label" for="confirm_over_limit">Tôi hiểu rủi ro và vẫn muốn đặt lệnh này.</label>
                            </div>
                        </div>
                    @endif

                    <div class="ts-side-switch mb-3" role="group" aria-label="Chiều lệnh">
                        <input type="radio" class="btn-check" name="side" id="side-buy" value="buy" @checked($side === 'buy')>
                        <label class="btn buy" for="side-buy"><i class="bi bi-arrow-down-circle"></i> Mua</label>
                        <input type="radio" class="btn-check" name="side" id="side-sell" value="sell" @checked($side === 'sell')>
                        <label class="btn sell" for="side-sell"><i class="bi bi-arrow-up-circle"></i> Bán</label>
                    </div>

                    <div class="mb-3">
                        <label for="type" class="form-label">Loại lệnh</label>
                        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                            @foreach (\App\Enums\OrderType::cases() as $orderType)
                                <option value="{{ $orderType->value }}" @selected($type === $orderType->value)>{{ $orderType->label() }}</option>
                            @endforeach
                        </select>
                        <div class="form-text" id="type-help"></div>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3" id="limit-price-group">
                        <label for="limit_price" class="form-label d-flex justify-content-between">
                            <span>Giá đặt (đ)</span>
                            <span class="fw-normal small text-secondary">{{ \App\Support\Format::money($stock->floor_price) }} – {{ \App\Support\Format::money($stock->ceiling_price) }}</span>
                        </label>
                        <div class="ts-stepper">
                            <button type="button" class="btn" data-step-dir="-1" aria-label="Giảm giá một bước"><i class="bi bi-dash-lg"></i></button>
                            <input id="limit_price" name="limit_price" type="number" inputmode="numeric" data-step-fn="tsTickSize"
                                   min="{{ $stock->floor_price }}" max="{{ $stock->ceiling_price }}" step="{{ \App\Models\Stock::tickSize($stock->last_price) }}"
                                   value="{{ old('limit_price', $stock->last_price) }}"
                                   class="form-control @error('limit_price') is-invalid @enderror">
                            <button type="button" class="btn" data-step-dir="1" aria-label="Tăng giá một bước"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="ts-chip px-floor" data-set-price="{{ $stock->floor_price }}">Sàn</button>
                            <button type="button" class="ts-chip px-ref" data-set-price="{{ $stock->reference_price }}">TC</button>
                            <button type="button" class="ts-chip" data-current-price data-set-price="{{ $stock->last_price }}">Giá hiện tại</button>
                            <button type="button" class="ts-chip px-ceil" data-set-price="{{ $stock->ceiling_price }}">Trần</button>
                        </div>
                        @error('limit_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="quantity" class="form-label d-flex justify-content-between">
                            <span>Khối lượng (cp)</span>
                            <span class="fw-normal small text-secondary">Tối đa <span class="num fw-semibold" id="ticket-max">—</span></span>
                        </label>
                        <div class="ts-stepper">
                            <button type="button" class="btn" data-step-dir="-1" aria-label="Giảm 100 cổ phiếu"><i class="bi bi-dash-lg"></i></button>
                            <input id="quantity" name="quantity" type="number" inputmode="numeric" min="100" step="100"
                                   value="{{ old('quantity', 100) }}"
                                   class="form-control @error('quantity') is-invalid @enderror">
                            <button type="button" class="btn" data-step-dir="1" aria-label="Tăng 100 cổ phiếu"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            @foreach ([25, 50, 75, 100] as $pct)
                                <button type="button" class="ts-chip" data-set-pct="{{ $pct }}">{{ $pct }}%</button>
                            @endforeach
                        </div>
                        @error('quantity')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="ts-tile px-3 py-1 mb-3">
                        <div class="ts-kv"><span>Tiền khả dụng</span><span>@money($wallet?->available()) đ</span></div>
                        <div class="ts-kv"><span>{{ $stock->symbol }} khả dụng</span><span>@money($holding?->availableQuantity() ?? 0) cp</span></div>
                        <div class="ts-kv"><span>Giá trị dự kiến</span><span id="ticket-value">—</span></div>
                        <div class="ts-kv"><span>Phí {{ number_format($feeRate * 100, 2, ',', '.') }}%<span id="ticket-tax-label" hidden> + thuế {{ number_format($taxRate * 100, 2, ',', '.') }}%</span></span><span id="ticket-fee">—</span></div>
                        <div class="ts-kv"><span id="ticket-total-label">Tổng tiền cần</span><span id="ticket-total" class="fs-6">—</span></div>
                    </div>

                    <button type="submit" class="btn btn-lg w-100" id="ticket-submit">Đặt lệnh</button>
                    <p class="small text-secondary mt-2 mb-0">
                        Lệnh MP khớp ngay theo giá hiện tại. Lệnh LO được giữ tiền hoặc cổ phiếu và chờ khớp.
                        Mô hình T+0: cổ phiếu và tiền về ngay khi khớp. <a href="{{ route('limits.index') }}">Giới hạn tỷ trọng</a>
                    </p>
                </form>

                @push('scripts')
                <script>
                    // Bước giá HOSE theo mức giá (giống Stock::tickSize).
                    window.tsTickSize = (p) => (p < 10000 ? 10 : (p < 50000 ? 50 : 100));
                    (function () {
                        const form = document.getElementById('order-ticket');
                        let lastPrice = {{ $stock->last_price }};
                        const currentPrice = form.querySelector('[data-current-price]');
                        const feeRate = {{ $feeRate }}, taxRate = {{ $taxRate }};
                        const maxFill = {{ \App\Models\MarketSetting::maxFillPerTick() }};
                        const cash = {{ (int) ($wallet?->available() ?? 0) }};
                        const shares = {{ (int) ($holding?->availableQuantity() ?? 0) }};
                        const fmt = (n) => Math.round(n).toLocaleString('vi-VN');
                        const priceInput = form.limit_price, qtyInput = form.quantity;

                        function side() { return form.querySelector('input[name=side]:checked')?.value ?? 'buy'; }
                        function price() { return form.type.value === 'LO' ? Number(priceInput.value || 0) : lastPrice; }
                        // Cùng quy tắc làm tròn từng lần khớp với FinanceCalculator.
                        function charge(qty, rate) {
                            const cost = (n) => Math.ceil(Math.round(n * price() * rate * 1e6) / 1e6);
                            if (form.type.value !== 'LO' || qty <= maxFill) return cost(qty);
                            return Math.floor(qty / maxFill) * cost(maxFill) + cost(qty % maxFill);
                        }
                        function maxQty() {
                            if (side() === 'sell') return Math.floor(shares / 100) * 100;
                            const p = price();
                            if (p <= 0) return 0;
                            let lo = 0, hi = Math.min({{ \App\Http\Requests\PlaceOrderRequest::MAX_QUANTITY }} / 100, Math.floor(cash / p / 100));
                            while (lo < hi) {
                                const lots = Math.ceil((lo + hi) / 2);
                                if (lots * 100 * p + charge(lots * 100, feeRate) <= cash) lo = lots;
                                else hi = lots - 1;
                            }
                            return lo * 100;
                        }
                        function refresh() {
                            const isLimit = form.type.value === 'LO';
                            const s = side();
                            document.getElementById('limit-price-group').hidden = ! isLimit;
                            priceInput.disabled = ! isLimit;
                            document.getElementById('type-help').textContent = isLimit
                                ? 'Đặt giá mong muốn; lệnh chờ khớp khi giá thị trường chạm giá đặt.'
                                : 'Khớp ngay theo giá hiện tại ' + fmt(lastPrice) + ' đ.';
                            const qty = Number(qtyInput.value || 0);
                            const value = qty * price();
                            const fee = charge(qty, feeRate) + (s === 'sell' ? charge(qty, taxRate) : 0);
                            document.getElementById('ticket-value').textContent = fmt(value) + ' đ';
                            document.getElementById('ticket-fee').textContent = fmt(fee) + ' đ';
                            document.getElementById('ticket-total-label').textContent = s === 'buy' ? 'Tổng tiền cần' : 'Tiền thu về dự kiến';
                            document.getElementById('ticket-total').textContent = fmt(s === 'buy' ? value + fee : value - fee) + ' đ';
                            document.getElementById('ticket-tax-label').hidden = s !== 'sell';
                            document.getElementById('ticket-max').textContent = fmt(maxQty()) + ' cp';
                            const btn = document.getElementById('ticket-submit');
                            btn.className = 'btn btn-lg w-100 ' + (s === 'buy' ? 'btn-success' : 'btn-danger');
                            btn.textContent = (s === 'buy' ? 'Đặt lệnh mua ' : 'Đặt lệnh bán ') + '{{ $stock->symbol }}';
                        }
                        document.addEventListener('ts:quote', ({ detail: quote }) => {
                            if (quote.symbol !== '{{ $stock->symbol }}') return;
                            lastPrice = quote.last_price;
                            currentPrice.dataset.setPrice = String(lastPrice);
                            // Cập nhật dự toán MP, giữ nguyên giá LO người dùng đang nhập.
                            refresh();
                        });
                        form.addEventListener('click', (e) => {
                            const p = e.target.closest('[data-set-price]');
                            if (p) { priceInput.value = p.dataset.setPrice; refresh(); }
                            const q = e.target.closest('[data-set-pct]');
                            if (q) {
                                const n = Math.max(100, Math.floor(maxQty() * Number(q.dataset.setPct) / 100 / 100) * 100);
                                qtyInput.value = n;
                                refresh();
                            }
                        });
                        form.addEventListener('input', refresh);
                        form.addEventListener('change', refresh);
                        refresh();
                    })();
                </script>
                @endpush
            @endif
        @endguest
    </div>
</div>

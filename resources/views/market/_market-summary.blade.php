@if ($tickerStocks->isNotEmpty())
<section class="mt-4" aria-label="Diễn biến thị trường">
    <h2 class="h5 fw-semibold mb-3">Diễn biến thị trường</h2>
    <div class="row g-3">
        {{-- Bảng trái: Top tăng giá / Top giảm giá --}}
        <div class="col-12 col-lg-6">
            <div class="card ts-board-card h-100" data-board-card>
                <div class="card-body d-flex flex-column">
                    @foreach ([
                        ['title' => 'Top tăng giá', 'items' => $topGainers, 'arrow' => '▲', 'empty' => 'Chưa có mã tăng giá trong phiên.'],
                        ['title' => 'Top giảm giá', 'items' => $topLosers, 'arrow' => '▼', 'empty' => 'Chưa có mã giảm giá trong phiên.'],
                    ] as $slideIndex => $slide)
                        <div class="ts-board-pane {{ $slideIndex === 0 ? 'is-active' : '' }}" data-board-pane="{{ $slideIndex }}">
                            <h3 class="h6 fw-semibold mb-3">{{ $slide['title'] }}</h3>
                            <div class="ts-board-head ts-board-grid-change">
                                <span>Mã cổ phiếu</span>
                                <span class="text-end">% thay đổi giá</span>
                                <span class="text-end">Khối lượng giao dịch</span>
                            </div>
                            <div class="ts-board-list">
                                @forelse ($slide['items'] as $item)
                                    <a href="{{ route('market.show', $item->symbol) }}" class="ts-board-row ts-board-grid-change">
                                        <span class="ts-board-sym-wrap">
                                            <span class="ts-board-avatar">{{ substr($item->symbol, 0, 2) }}</span>
                                            <span class="ts-symbol">{{ $item->symbol }}</span>
                                        </span>
                                        <span class="text-end num fw-semibold {{ $item->priceClass() }}">
                                            {{ $slide['arrow'] }} {{ \App\Support\Format::weight(abs($item->changePercent())) }}
                                        </span>
                                        <span class="text-end num ts-board-vol">@money($item->volume)</span>
                                    </a>
                                @empty
                                    <div class="text-secondary small py-4 text-center">{{ $slide['empty'] }}</div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach

                    <div class="ts-board-dots mt-auto pt-3" role="tablist" aria-label="Chuyển bảng Top tăng/giảm giá">
                        <button type="button" class="ts-board-dot is-active" data-board-dot="0" aria-label="Top tăng giá" aria-selected="true"></button>
                        <button type="button" class="ts-board-dot" data-board-dot="1" aria-label="Top giảm giá" aria-selected="false"></button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bảng phải: Top giá trị giao dịch / Top giá trị giảm giá --}}
        <div class="col-12 col-lg-6">
            @php
                $maxTurnover = max(1, (int) $topTurnover->max(fn ($s) => $s->last_price * $s->volume));
                $maxLoserVal = max(1, (int) $topLosersValue->max(fn ($s) => $s->last_price * $s->volume));
            @endphp
            <div class="card ts-board-card h-100" data-board-card>
                <div class="card-body d-flex flex-column">
                    @foreach ([
                        ['title' => 'Top giá trị giao dịch', 'items' => $topTurnover, 'max' => $maxTurnover, 'tone' => 'up', 'sign' => '', 'empty' => 'Chưa có dữ liệu giao dịch.'],
                        ['title' => 'Top giá trị nhóm giảm giá', 'items' => $topLosersValue, 'max' => $maxLoserVal, 'tone' => 'down', 'sign' => '-', 'empty' => 'Chưa có mã giảm giá trong phiên.'],
                    ] as $slideIndex => $slide)
                        <div class="ts-board-pane {{ $slideIndex === 0 ? 'is-active' : '' }}" data-board-pane="{{ $slideIndex }}">
                            <h3 class="h6 fw-semibold mb-3">{{ $slide['title'] }}</h3>
                            <div class="ts-board-head ts-board-grid-bar">
                                <span>Mã cổ phiếu</span>
                                <span></span>
                                <span class="text-end">Giá trị giao dịch</span>
                            </div>
                            <div class="ts-board-list">
                                @forelse ($slide['items'] as $item)
                                    @php
                                        $val = $item->last_price * $item->volume;
                                        $pct = $val > 0 ? max(8, (int) round(($val / $slide['max']) * 100)) : 0;
                                    @endphp
                                    <a href="{{ route('market.show', $item->symbol) }}" class="ts-board-row ts-board-grid-bar">
                                        <span class="ts-board-sym-wrap">
                                            <span class="ts-board-avatar">{{ substr($item->symbol, 0, 2) }}</span>
                                            <span class="ts-symbol">{{ $item->symbol }}</span>
                                        </span>
                                        <span class="ts-board-bar-wrap" aria-hidden="true">
                                            @if ($pct > 0)
                                                <span class="ts-board-bar {{ $slide['tone'] }}" style="width: {{ $pct }}%"></span>
                                            @endif
                                        </span>
                                        <span class="text-end num fw-semibold {{ $slide['tone'] === 'down' ? 'px-down' : 'px-up' }}">
                                            {{ $val > 0 ? $slide['sign'].\App\Support\Format::compactMoney($val) : '0 đ' }}
                                        </span>
                                    </a>
                                @empty
                                    <div class="text-secondary small py-4 text-center">{{ $slide['empty'] }}</div>
                                @endforelse
                            </div>
                        </div>
                    @endforeach

                    <div class="ts-board-dots mt-auto pt-3" role="tablist" aria-label="Chuyển bảng Top giá trị giao dịch">
                        <button type="button" class="ts-board-dot is-active" data-board-dot="0" aria-label="Top giá trị giao dịch" aria-selected="true"></button>
                        <button type="button" class="ts-board-dot" data-board-dot="1" aria-label="Top giá trị nhóm giảm giá" aria-selected="false"></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

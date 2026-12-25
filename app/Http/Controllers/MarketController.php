<?php

namespace App\Http\Controllers;

use App\Enums\StockStatus;
use App\Models\MarketSetting;
use App\Models\Stock;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Bảng giá và chi tiết mã (M02, quy trình 5.2). Khách cũng xem được. */
class MarketController extends Controller
{
    private const SORTS = ['symbol', 'last_price', 'change', 'volume'];

    // Thêm một mốc để nhận biết khi phần đầu của cây nến nằm ngoài cửa sổ dữ liệu.
    private const CHART_LIMIT = 720;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'industry' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:'.implode(',', self::SORTS)],
            'dir' => ['nullable', 'in:asc,desc'],
        ]);
        $sort = $filters['sort'] ?? 'symbol';
        $dir = $filters['dir'] ?? 'asc';

        $stocks = Stock::query()
            ->visible()
            ->search($filters['q'] ?? null)
            ->when($filters['industry'] ?? null, fn ($q, $industry) => $q->where('industry', $industry))
            ->when(
                $sort === 'change',
                fn ($q) => $q->orderByRaw('(last_price - reference_price) * 1.0 / reference_price '.$dir),
                fn ($q) => $q->orderBy($sort, $dir),
            )
            ->paginate(config('tradesim.per_page'))
            ->withQueryString();

        $lastUpdate = Stock::query()->visible()->max('last_price_at');
        $tickerStocks = Stock::query()
            ->visible()
            ->orderBy('symbol')
            ->get(['id', 'symbol', 'name', 'reference_price', 'ceiling_price', 'floor_price', 'last_price', 'volume']);
        $user = $request->user();
        $canTrade = $user?->can('trade') ?? false;
        $watchedStockIds = $canTrade ? $user->watchlists()->pluck('stock_id')->flip()->all() : [];

        return view('market.index', [
            'stocks' => $stocks,
            'tickerStocks' => $tickerStocks,
            'topGainers' => $tickerStocks->filter(fn (Stock $s) => $s->change() > 0)->sortByDesc(fn (Stock $s) => $s->changePercent())->take(5)->values(),
            'topLosers' => $tickerStocks->filter(fn (Stock $s) => $s->change() < 0)->sortBy(fn (Stock $s) => $s->changePercent())->take(5)->values(),
            'topTurnover' => $tickerStocks->sortByDesc(fn (Stock $s) => $s->last_price * $s->volume)->take(5)->values(),
            'topLosersValue' => $tickerStocks->filter(fn (Stock $s) => $s->change() < 0)->sortByDesc(fn (Stock $s) => $s->last_price * $s->volume)->take(5)->values(),
            'canTrade' => $canTrade,
            'watchedStockIds' => $watchedStockIds,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'industries' => Stock::query()->visible()->whereNotNull('industry')->distinct()->orderBy('industry')->pluck('industry'),
            'lastUpdate' => $lastUpdate ? Carbon::parse($lastUpdate) : null,
            'marketOpen' => MarketSetting::isMarketOpen(),
            'statusLabel' => MarketSetting::statusLabel(),
        ]);
    }

    /**
     * Giá mới nhất dạng JSON cho bảng giá tự cập nhật (FR-25). Công khai như trang bảng giá.
     * Trả kèm nguồn và thời điểm giá (BR-12).
     */
    public function live(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'symbols' => ['nullable', 'string', 'max:1000'],
            'chart_since' => ['sometimes', 'integer', 'min:0', 'max:253402300799'],
        ]);
        $symbols = collect(explode(',', strtoupper((string) ($filters['symbols'] ?? ''))))
            ->map(fn ($s) => trim($s))->filter()->take(100)->values();

        $open = MarketSetting::isMarketOpen();
        $stocks = Stock::query()->visible()
            ->when($symbols->isNotEmpty(), fn ($q) => $q->whereIn('symbol', $symbols))
            ->get();
        $lastUpdate = $stocks->max('last_price_at');
        $withChart = isset($filters['chart_since']) && $symbols->count() === 1;

        return response()->json([
            'open' => $open,
            'interval_seconds' => MarketSetting::priceIntervalSeconds(),
            'status' => MarketSetting::statusLabel(),
            'updated_at_text' => Format::datetime($lastUpdate),
            'stocks' => $stocks->map(fn (Stock $s) => [
                'symbol' => $s->symbol,
                'last_price' => $s->last_price,
                'reference_price' => $s->reference_price,
                'ceiling_price' => $s->ceiling_price,
                'floor_price' => $s->floor_price,
                'tick_size' => Stock::tickSize($s->last_price),
                ...($withChart ? ['samples' => $this->samples($s, (int) $filters['chart_since'])] : []),
                'change' => $s->change(),
                'change_text' => Format::signed($s->change()).' ('.Format::percent($s->changePercent()).')',
                'percent_text' => Format::weight(abs($s->changePercent())),
                'volume' => $s->volume,
                'price_class' => $s->priceClass(),
                'price_source' => $s->price_source,
                'price_at_text' => Format::datetime($s->last_price_at),
                'stale' => $s->isStale($open),
            ])->values()->all(),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Trả cả giây cuối để lấy đủ những lần cập nhật trùng giây. Thứ tự id quyết định giá mở/đóng khi trùng giờ.
     *
     * @return list<array{int, int}>
     */
    private function samples(Stock $stock, int $since = 0): array
    {
        return $stock->prices()
            ->when($since > 0, fn ($query) => $query->where('recorded_at', '>=', Carbon::createFromTimestampUTC($since)))
            ->orderByDesc('recorded_at')->orderByDesc('id')
            ->limit(self::CHART_LIMIT + 1)->get(['recorded_at', 'price'])
            ->reverse()->map(fn ($point) => [$point->recorded_at->getTimestamp(), $point->price])
            ->values()->all();
    }

    /** Danh sách mã đang hiển thị cho ô tìm nhanh ở thanh trên (cache 5 phút). */
    public function symbols(): JsonResponse
    {
        $list = Cache::remember('ts:nav-symbols', 300, fn () => Stock::query()->visible()->orderBy('symbol')->get(['symbol', 'name'])
            ->map(fn (Stock $s) => ['symbol' => $s->symbol, 'name' => $s->name])->all());

        return response()->json($list)->header('Cache-Control', 'public, max-age=300');
    }

    public function show(Request $request, Stock $stock): View
    {
        abort_if($stock->status === StockStatus::Hidden, 404);

        // Thông tin cho phiếu đặt lệnh của Trader.
        $user = $request->user();
        $canTrade = $user?->can('trade') ?? false;

        return view('market.show', [
            'stock' => $stock,
            'canTrade' => $canTrade,
            'wallet' => $canTrade ? $user->wallet()->first() : null,
            'holding' => $canTrade ? $user->holdings()->where('stock_id', $stock->id)->first() : null,
            'watching' => $canTrade && $user->watchlists()->where('stock_id', $stock->id)->exists(),
            'marketOpen' => MarketSetting::isMarketOpen(),
            'feeRate' => (float) MarketSetting::value('fee_rate'),
            'taxRate' => (float) MarketSetting::value('sell_tax_rate'),
            'chartSamples' => $this->samples($stock),
            'chartLimit' => self::CHART_LIMIT,
        ]);
    }
}

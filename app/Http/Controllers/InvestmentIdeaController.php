<?php

namespace App\Http\Controllers;

use App\Models\MarketSetting;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Ý tưởng đầu tư: lọc các mã cổ phiếu có giá đang tăng trong thời gian gần. */
class InvestmentIdeaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $window = $request->query('window', '5');
        if (! in_array($window, ['5', '7', 'session'], true)) {
            $window = '5';
        }

        $limit = $window === '7' ? 7 : 5;
        $stocks = Stock::query()
            ->visible()
            ->with(['prices' => fn ($q) => $q->orderByDesc('recorded_at')->orderByDesc('id')->limit(7)])
            ->orderBy('symbol')
            ->get();

        $ideas = $stocks
            ->map(function (Stock $stock) use ($window, $limit): ?array {
                $points = $this->recentPoints($stock, $limit);
                $baseline = $window === 'session' ? $stock->reference_price : $points[0];
                $recentGain = $stock->last_price - $baseline;
                $sessionGain = $stock->change();

                $isRising = $window === 'session'
                    ? $sessionGain > 0
                    : (($recentGain > 0 && $sessionGain >= 0) || $sessionGain > 0);

                if (! $isRising) {
                    return null;
                }

                $recentPercent = $baseline > 0 ? ($recentGain / $baseline) * 100 : 0.0;

                return [
                    'stock' => $stock,
                    'baseline' => $baseline,
                    'recent_gain' => $recentGain,
                    'recent_percent' => $recentPercent,
                    'session_percent' => $stock->changePercent(),
                    'up_steps' => $this->countUpSteps($points),
                    'step_total' => max(1, count($points) - 1),
                    'sparkline' => $this->sparklinePoints($points),
                ];
            })
            ->filter()
            ->sort(function (array $a, array $b): int {
                return ($b['recent_percent'] <=> $a['recent_percent'])
                    ?: ($b['session_percent'] <=> $a['session_percent'])
                    ?: ($a['stock']->symbol <=> $b['stock']->symbol);
            })
            ->values();

        $user = $request->user();
        $canTrade = $user?->can('trade') ?? false;
        $watchedStockIds = $canTrade ? $user->watchlists()->pluck('stock_id')->flip()->all() : [];
        $lastUpdate = $stocks->max('last_price_at');

        return view('ideas.index', [
            'ideas' => $ideas,
            'window' => $window,
            'totalStocks' => $stocks->count(),
            'canTrade' => $canTrade,
            'watchedStockIds' => $watchedStockIds,
            'lastUpdate' => $lastUpdate ? Carbon::parse($lastUpdate) : null,
            'marketOpen' => MarketSetting::isMarketOpen(),
            'statusLabel' => MarketSetting::statusLabel(),
        ]);
    }

    /** @return list<int> */
    private function recentPoints(Stock $stock, int $limit): array
    {
        $points = $stock->prices
            ->take($limit)
            ->reverse()
            ->pluck('price')
            ->map(fn ($p) => (int) $p)
            ->values()
            ->all();

        if ($points === []) {
            return [$stock->reference_price, $stock->last_price];
        }

        if (end($points) !== $stock->last_price) {
            $points[] = $stock->last_price;
        }

        if (count($points) === 1) {
            array_unshift($points, $stock->reference_price);
        }

        return $points;
    }

    /** @param list<int> $points */
    private function countUpSteps(array $points): int
    {
        $up = 0;
        for ($i = 1, $n = count($points); $i < $n; $i++) {
            if ($points[$i] > $points[$i - 1]) {
                $up++;
            }
        }

        return $up;
    }

    /** @param list<int> $points */
    private function sparklinePoints(array $points): string
    {
        $min = min($points);
        $max = max($points);
        $span = max(1, $max - $min);
        $count = count($points);
        $coords = [];

        foreach ($points as $i => $price) {
            $x = $count > 1 ? round(($i / ($count - 1)) * 72, 1) : 36;
            $y = round(20 - (($price - $min) / $span) * 16, 1);
            $coords[] = "{$x},{$y}";
        }

        return implode(' ', $coords);
    }
}

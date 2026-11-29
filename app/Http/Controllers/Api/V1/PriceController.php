<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MarketSetting;
use App\Models\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/prices — bảng giá chỉ đọc (FR-26, thiết kế mục 6.5). Token cần quyền prices:read.
 * Luôn trả kèm nguồn và thời điểm của giá (BR-12).
 */
class PriceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isActive(), 403, 'Tài khoản đang bị khóa.');

        $filters = $request->validate([
            'symbols' => ['nullable', 'string', 'max:500'],
        ]);
        $symbols = collect(explode(',', strtoupper((string) ($filters['symbols'] ?? ''))))
            ->map(fn ($s) => trim($s))->filter()->values();

        $marketOpen = MarketSetting::isMarketOpen();
        $stocks = Stock::query()->visible()
            ->when($symbols->isNotEmpty(), fn ($q) => $q->whereIn('symbol', $symbols))
            ->orderBy('symbol')->get();

        return response()->json([
            'market' => [
                'open' => $marketOpen,
                'status' => MarketSetting::statusLabel(),
            ],
            'data' => $stocks->map(fn (Stock $s) => [
                'symbol' => $s->symbol,
                'name' => $s->name,
                'exchange' => $s->exchange,
                'status' => $s->status->value,
                'reference_price' => $s->reference_price,
                'ceiling_price' => $s->ceiling_price,
                'floor_price' => $s->floor_price,
                'last_price' => $s->last_price,
                'change' => $s->change(),
                'change_percent' => round($s->changePercent(), 2),
                'volume' => $s->volume,
                'price_source' => $s->price_source,
                'price_at' => $s->last_price_at?->toIso8601String(),
                'stale' => $s->isStale($marketOpen),
            ])->all(),
            'disclaimer' => config('tradesim.disclaimer'),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PortfolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/portfolio — danh mục của CHÍNH chủ token (FR-26, BR-17). Token cần quyền portfolio:read.
 * Số liệu tính theo mục 6.2, giống trang Danh mục.
 */
class PortfolioController extends Controller
{
    public function index(Request $request, PortfolioService $portfolio): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isActive() && $user->isTrader(), 403, 'Chỉ tài khoản nhà đầu tư đang hoạt động được xem danh mục.');

        $s = $portfolio->summary($user);

        return response()->json([
            'data' => [
                'cash' => $s['cash'],
                'reserved' => $s['reserved'],
                'available' => $s['available'],
                'stock_value' => $s['stock_value'],
                'total_assets' => $s['total_assets'],
                'net_invested' => $s['net_invested'],
                'realized_pnl' => $s['realized'],
                'unrealized_pnl' => $s['unrealized'],
                'roi_percent' => round($s['roi'], 4),
                'cash_weight_percent' => round($s['cash_weight'], 4),
                'holdings' => collect($s['rows'])->where('quantity', '>', 0)->map(fn ($r) => [
                    'symbol' => $r['symbol'],
                    'quantity' => $r['quantity'],
                    'available_quantity' => $r['available'],
                    'average_cost' => round($r['average_cost'], 4),
                    'total_cost' => $r['cost'],
                    'valuation_price' => $r['price'],
                    'price_at' => $r['price_at']?->toIso8601String(),
                    'value' => $r['value'],
                    'unrealized_pnl' => $r['unrealized'],
                    'realized_pnl' => $r['realized'],
                    'weight_percent' => round($r['weight'], 4),
                ])->values()->all(),
            ],
            'currency' => 'VND (tiền ảo)',
            'disclaimer' => config('tradesim.disclaimer'),
        ]);
    }
}

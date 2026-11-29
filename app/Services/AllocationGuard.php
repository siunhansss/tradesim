<?php

namespace App\Services;

use App\Models\AllocationLimit;
use App\Models\Holding;
use App\Models\Stock;
use App\Models\User;

/**
 * Giới hạn tỷ trọng theo mã (quy trình 5.9e, FR-21, UC20).
 *
 * Khi đặt lệnh mua, ước tính tỷ trọng của mã sau khi lệnh khớp toàn bộ:
 *   tỷ trọng = (giá trị đang nắm giữ + KL × giá) / (tổng tài sản − phí mua ước tính) × 100%.
 * Mua cổ phiếu chỉ chuyển tiền mặt thành cổ phiếu nên tổng tài sản chỉ giảm phần phí.
 * Nếu vượt ngưỡng, giao diện yêu cầu người dùng xác nhận trước khi gửi lệnh.
 */
class AllocationGuard
{
    public function __construct(
        private PortfolioService $portfolio,
        private FinanceCalculator $calc,
    ) {}

    /** Ngưỡng áp dụng cho một mã: ngưỡng riêng của mã được ưu tiên hơn ngưỡng chung. */
    public function limitFor(User $user, Stock $stock): ?float
    {
        $limits = AllocationLimit::query()->where('user_id', $user->id)
            ->where(fn ($q) => $q->where('stock_id', $stock->id)->orWhereNull('stock_id'))
            ->get();

        $specific = $limits->firstWhere('stock_id', $stock->id);
        $general = $limits->first(fn (AllocationLimit $l) => $l->stock_id === null);
        $limit = $specific ?? $general;

        return $limit ? (float) $limit->max_weight : null;
    }

    /**
     * @return array{limit: float, weight: float}|null null nếu không vượt ngưỡng hoặc không đặt ngưỡng
     */
    public function check(User $user, Stock $stock, int $quantity, int $price): ?array
    {
        $limit = $this->limitFor($user, $stock);
        if ($limit === null) {
            return null;
        }

        $weight = $this->estimatedWeight($user, $stock, $quantity, $price);

        return $weight > $limit ? ['limit' => $limit, 'weight' => $weight] : null;
    }

    public function estimatedWeight(User $user, Stock $stock, int $quantity, int $price): float
    {
        $summary = $this->portfolio->summary($user);
        $held = (int) Holding::query()->where('user_id', $user->id)->where('stock_id', $stock->id)->value('quantity');

        $buy = $this->calc->buy($quantity, $price);
        $stockValue = $held * $stock->last_price + $buy['value'];
        $total = $summary['total_assets'] - $buy['fee'];

        return $total > 0 ? $stockValue / $total * 100 : 100.0;
    }
}

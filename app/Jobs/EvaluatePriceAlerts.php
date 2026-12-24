<?php

namespace App\Jobs;

use App\Enums\AlertStatus;
use App\Models\PriceAlert;
use App\Notifications\PriceAlertTriggered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Kiểm tra cảnh báo giá sau mỗi lần cập nhật giá (quy trình 5.7).
 * Mỗi lần đổi giá có một job riêng. Cập nhật có điều kiện để tránh gửi trùng.
 */
class EvaluatePriceAlerts implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  list<int>|null  $stockIds  chỉ kiểm tra các mã này, null là mọi mã
     * @param  array<int, int>  $prices  giá tại thời điểm phát sự kiện, để trống khi kiểm tra thủ công
     */
    public function __construct(
        public ?array $stockIds = null,
        public array $prices = [],
        public ?string $recordedAt = null,
    ) {}

    public function handle(): void
    {
        $recordedAt = $this->recordedAt ?? null;
        $alerts = PriceAlert::query()
            ->with(['stock:id,symbol,last_price', 'user'])
            ->where('status', AlertStatus::Active->value)
            ->when($recordedAt, fn ($q) => $q->where('updated_at', '<=', $recordedAt))
            ->when($this->stockIds !== null, fn ($q) => $q->whereIn('stock_id', $this->stockIds))
            ->get();

        foreach ($alerts as $alert) {
            $price = $this->prices[$alert->stock_id] ?? $alert->stock->last_price;
            if (! $alert->condition->isMet($price, $alert->target_price)) {
                continue;
            }

            // Cập nhật có điều kiện: chỉ một tiến trình chuyển được active -> triggered (BR-19).
            $updated = PriceAlert::query()->whereKey($alert->id)->where('status', AlertStatus::Active->value)
                ->where('updated_at', $alert->updated_at)
                ->where('condition', $alert->condition->value)
                ->where('target_price', $alert->target_price)
                ->update(['status' => AlertStatus::Triggered->value, 'triggered_at' => $recordedAt ?? now(), 'triggered_price' => $price]);

            if ($updated === 1) {
                $alert->refresh();
                $alert->user->notify(new PriceAlertTriggered($alert, $alert->stock->symbol));
            }
        }
    }
}

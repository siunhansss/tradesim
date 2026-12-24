<?php

namespace App\Listeners;

use App\Events\PricesUpdated;
use App\Jobs\EvaluatePriceAlerts;

/** Sau mỗi lần cập nhật giá, đưa một job kiểm tra cảnh báo của các mã vừa đổi giá vào Queue (quy trình 5.7). */
class QueuePriceAlertEvaluation
{
    public function handle(PricesUpdated $event): void
    {
        if ($event->stockIds !== []) {
            EvaluatePriceAlerts::dispatch($event->stockIds, $event->prices, $event->recordedAt);
        }
    }
}

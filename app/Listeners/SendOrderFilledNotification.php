<?php

namespace App\Listeners;

use App\Events\OrderFilled;
use App\Models\User;
use App\Notifications\OrderFilledNotification;
use App\Services\AuditLogger;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Chạy qua Queue (tiêu chí nghiệm thu mục 11): lỗi được ghi vào failed_jobs và chạy lại được
 * bằng php artisan queue:retry. Laravel tự đăng ký listener nhờ kiểu tham số của handle().
 */
class SendOrderFilledNotification implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private AuditLogger $audit) {}

    public function handle(OrderFilled $event): void
    {
        $order = $event->order;
        $trade = $event->trade;

        // OrderFilled ghi audit log và tạo thông báo (đặc tả mục 14.3).
        $this->audit->log('order.fill', $order, 'ok', [
            'trade_id' => $trade->id,
            'quantity' => $trade->quantity,
            'price' => $trade->price,
            'status' => $order->status->value,
        ]);

        // Truy vấn trực tiếp thay vì $order->user để không vi phạm preventLazyLoading.
        User::query()->find($order->user_id)?->notify(new OrderFilledNotification($order, $trade));
    }
}

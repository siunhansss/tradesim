<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Stock;
use App\Support\Format;
use Illuminate\Notifications\Notification;

/** Thông báo hủy lệnh trong ứng dụng. Không chứa số dư hay tài sản (BR-20). */
class OrderCancelledNotification extends Notification
{
    public function __construct(private Order $order, private string $reason, private bool $bySystem) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        $symbol = Stock::query()->whereKey($this->order->stock_id)->value('symbol');
        $part = $this->order->filled_quantity > 0
            ? 'đã hủy phần chưa khớp ('.Format::money($this->order->filled_quantity).' cp đã khớp được giữ nguyên)'
            : 'đã bị hủy';

        return [
            'kind' => 'order_cancelled',
            'message' => "Lệnh #{$this->order->id} {$this->order->side->label()} {$symbol} {$part}"
                .($this->bySystem ? ": {$this->reason}." : '.'),
            'url' => route('orders.index'),
        ];
    }
}

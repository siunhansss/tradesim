<?php

namespace App\Listeners;

use App\Events\OrderCancelled;
use App\Models\User;
use App\Notifications\OrderCancelledNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Thông báo hủy lệnh qua Queue, cùng cơ chế với khớp lệnh (quy trình 5.7). */
class SendOrderCancelledNotification implements ShouldQueue
{
    public int $tries = 3;

    public function handle(OrderCancelled $event): void
    {
        User::query()->find($event->order->user_id)
            ?->notify(new OrderCancelledNotification($event->order, $event->reason, $event->bySystem));
    }
}

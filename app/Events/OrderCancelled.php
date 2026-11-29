<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Phát khi một lệnh bị hủy (người dùng hủy hoặc hệ thống hủy lúc chốt phiên), sau khi transaction commit.
 * Dùng cùng cơ chế thông báo với OrderFilled (quy trình 5.7).
 */
class OrderCancelled implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $reason,
        public bool $bySystem = false,
    ) {}
}

<?php

namespace App\Events;

use App\Models\Order;
use App\Models\Trade;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Phát sau mỗi lần khớp lệnh; chỉ phát khi transaction khớp lệnh đã commit thành công.
 * Listener chạy qua Queue: ghi audit log và tạo thông báo (đặc tả mục 14.3).
 */
class OrderFilled implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order, public Trade $trade) {}
}

<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Phát sau mỗi lần Price Engine cập nhật giá; listener đưa job kiểm tra cảnh báo vào Queue (quy trình 5.6, 5.7). */
class PricesUpdated
{
    use Dispatchable;

    /** @param  list<int>  $stockIds  các mã vừa đổi giá */
    public function __construct(public array $stockIds) {}
}

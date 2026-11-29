<?php

namespace App\Policies;

use App\Models\AllocationLimit;
use App\Models\User;

class AllocationLimitPolicy
{
    /** Chỉ chủ ngưỡng được xóa (ma trận phân quyền mục 5.2: đặt giới hạn tỷ trọng – own). */
    public function delete(User $user, AllocationLimit $limit): bool
    {
        return $limit->user_id === $user->id;
    }
}

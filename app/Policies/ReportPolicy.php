<?php

namespace App\Policies;

use App\Models\User;

/**
 * Báo cáo tài chính và file CSV (mục 8.2, tiêu chí mục 11: người dùng không xem/xuất được báo cáo của người khác).
 * Đăng ký bằng Gate 'view-report' trong AppServiceProvider vì báo cáo không phải một model riêng.
 */
class ReportPolicy
{
    /** Chỉ chủ tài khoản nhà đầu tư xem và xuất báo cáo của chính mình; Admin không xuất báo cáo của người khác. */
    public function view(User $actor, User $owner): bool
    {
        return $actor->id === $owner->id && $actor->isTrader();
    }
}

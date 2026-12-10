<?php

namespace App\Policies;

use App\Models\User;

/**
 * Quyền trên tài khoản người dùng (thiết kế mục 5.2, BR-17).
 * Laravel tự nhận policy này cho model User theo quy ước tên.
 */
class UserPolicy
{
    /** Xem chi tiết tài chính: chủ tài khoản, hoặc Admin khi đối soát/hỗ trợ (mỗi lần xem ghi audit log). */
    public function viewFinance(User $actor, User $owner): bool
    {
        return $actor->id === $owner->id || ($actor->isAdmin() && $actor->isActive());
    }

    /** Điều chỉnh vốn bằng bút toán ADJUST: chỉ Admin, chỉ cho tài khoản nhà đầu tư. */
    public function adjust(User $actor, User $owner): bool
    {
        return $actor->isAdmin() && $actor->isActive() && $owner->isTrader();
    }

    /** Xóa tài khoản: chỉ Admin, không tự xóa mình. Ràng buộc "đã có giao dịch" kiểm tra ở controller để báo lý do. */
    public function delete(User $actor, User $owner): bool
    {
        return $actor->isAdmin() && $actor->isActive() && $actor->id !== $owner->id;
    }
}

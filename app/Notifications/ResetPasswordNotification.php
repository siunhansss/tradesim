<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** Email đặt lại mật khẩu (UC03), gửi qua Queue. Không ghi token vào log (mục 8.2). */
class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('[TradeSim] Đặt lại mật khẩu')
            ->greeting('Xin chào,')
            ->line('Bạn nhận được email này vì có yêu cầu đặt lại mật khẩu cho tài khoản TradeSim của bạn.')
            ->action('Đặt lại mật khẩu', $url)
            ->line("Liên kết có hiệu lực trong {$expire} phút.")
            ->line('Nếu bạn không yêu cầu, hãy bỏ qua email này; mật khẩu hiện tại vẫn giữ nguyên.')
            ->salutation('TradeSim · Môi trường mô phỏng phục vụ học tập, không dùng tiền thật.');
    }
}

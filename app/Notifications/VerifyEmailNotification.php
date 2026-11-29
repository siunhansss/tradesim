<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email xác minh địa chỉ (UC03). Gửi qua Queue để lỗi máy chủ mail không làm hỏng việc đăng ký;
 * lỗi được ghi vào failed_jobs và chạy lại được.
 */
class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('[TradeSim] Xác minh địa chỉ email')
            ->greeting('Xin chào,')
            ->line('Cảm ơn bạn đã đăng ký TradeSim. Bấm nút dưới đây để xác minh địa chỉ email.')
            ->action('Xác minh email', $url)
            ->line('Liên kết có hiệu lực trong '.config('auth.verification.expire', 60).' phút. Nếu bạn không đăng ký, hãy bỏ qua email này.')
            ->salutation('TradeSim · Môi trường mô phỏng phục vụ học tập, không dùng tiền thật.');
    }
}

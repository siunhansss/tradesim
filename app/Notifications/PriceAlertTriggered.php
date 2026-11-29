<?php

namespace App\Notifications;

use App\Models\PriceAlert;
use App\Support\Format;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Thông báo cảnh báo giá trong ứng dụng và qua email (FR-24, quy trình 5.7).
 * Không chứa số dư hay chi tiết tài sản; chỉ nêu sự kiện và đường dẫn để đăng nhập xem (BR-20).
 */
class PriceAlertTriggered extends Notification
{
    public function __construct(private PriceAlert $alert, private string $symbol) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[TradeSim] {$this->symbol} chạm ngưỡng cảnh báo giá")
            ->greeting('Xin chào,')
            ->line($this->message())
            ->action('Đăng nhập để xem chi tiết', route('market.show', $this->symbol))
            ->line('Cảnh báo này đã chuyển sang trạng thái "Đã kích hoạt" và sẽ không gửi lại cho đến khi bạn bật lại.')
            ->salutation('TradeSim · Môi trường mô phỏng phục vụ học tập, không dùng tiền thật.');
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'price_alert',
            'message' => $this->message(),
            'url' => route('market.show', $this->symbol),
        ];
    }

    private function message(): string
    {
        return "{$this->symbol} chạm ngưỡng: giá ".Format::money($this->alert->triggered_price).' đ ('
            .mb_strtolower($this->alert->condition->label()).' '.Format::money($this->alert->target_price).' đ).';
    }
}

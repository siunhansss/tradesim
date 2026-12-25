<?php

use App\Models\MarketSetting;
use App\Services\PriceSchedule;
use Illuminate\Support\Facades\Schedule;

/*
| Lịch chạy tác vụ định kỳ (mục 8.3). Trên máy dev chạy: php artisan schedule:work
|
| - Price Engine: lịch gọi mỗi 5 giây nhưng chỉ chạy khi đã qua đủ chu kỳ price_interval_seconds
|   (mặc định 30 giây, demo 5 giây – mục 6.2). Engine tự bỏ qua khi phiên mô phỏng đóng.
| - Chốt khi hết phiên cuối, chụp ảnh danh mục theo snapshot_time (mặc định 15:05), đối soát 15:10;
|   thứ Hai đến thứ Sáu, giờ Việt Nam.
*/

// Tên riêng để khóa 24 giờ còn sót từ phiên bản cũ không chặn lịch mới.
Schedule::command('tradesim:prices --scheduled')
    ->everyFiveSeconds()
    ->when(fn () => PriceSchedule::shouldRun())
    ->createMutexNameUsing(PriceSchedule::MUTEX)
    ->withoutOverlapping(PriceSchedule::LOCK_MINUTES);

// Đọc cấu hình khi xét lịch để không truy vấn CSDL khi khởi động Artisan hay chạy migrate.
Schedule::command('tradesim:close-session')
    ->weekdays()
    ->everyMinute()
    ->timezone(config('tradesim.display_timezone'))
    ->when(fn () => now(config('tradesim.display_timezone'))->format('H:i') === MarketSetting::closeTime())
    ->withoutOverlapping();

// Chụp ảnh danh mục theo giờ Admin cấu hình (quy trình 5.9c, BR-16). Chốt phiên cũng tự chụp.
Schedule::command('tradesim:snapshot')
    ->weekdays()
    ->everyMinute()
    ->timezone('Asia/Ho_Chi_Minh')
    ->when(fn () => now('Asia/Ho_Chi_Minh')->format('H:i') === (string) MarketSetting::value('snapshot_time'))
    ->withoutOverlapping();

// Đối soát dữ liệu lúc 15:10 giờ Việt Nam (issue #20).
Schedule::command('tradesim:reconcile')
    ->weekdays()
    ->at('15:10')
    ->timezone('Asia/Ho_Chi_Minh');

// Xử lý hàng đợi (cảnh báo giá, thông báo, email) mỗi phút khi đang chạy schedule:work, không cần mở thêm cửa sổ queue:work.
Schedule::command('queue:work --stop-when-empty --tries=3')
    ->everyMinute()
    ->withoutOverlapping();

// Dọn job lỗi cũ hơn 30 ngày; job lỗi gần đây vẫn chạy lại được bằng queue:retry.
Schedule::command('queue:prune-failed --hours=720')->daily();

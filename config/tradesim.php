<?php

return [
    // Lưu thời gian ở UTC, hiển thị theo giờ Việt Nam.
    'display_timezone' => env('TRADESIM_DISPLAY_TIMEZONE', 'Asia/Ho_Chi_Minh'),

    // Trạng thái phiên khi CSDL chưa có cấu hình market_mode: auto | open | closed (mục 6.2).
    'default_market_mode' => env('TRADESIM_DEFAULT_MARKET_MODE', 'auto'),

    // Bắt buộc xác minh email trước khi giao dịch (UC03). Tắt khi chưa cấu hình gửi mail thật.
    'require_email_verification' => (bool) env('TRADESIM_REQUIRE_EMAIL_VERIFICATION', false),

    // Số dòng mỗi trang cho các danh sách có phân trang.
    'per_page' => 15,

    // Dòng nhắc hiển thị trên mọi trang (mục 12.3).
    'disclaimer' => 'Môi trường mô phỏng phục vụ học tập. Số dư là tiền ảo, không nạp/rút, không quy đổi thành tiền thật.',
];

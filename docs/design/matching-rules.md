# Quy tắc giá và khớp lệnh mô phỏng

Bổ sung cho mục 6.2 của đặc tả. Mã nguồn: `App\Services\PriceEngine`, `App\Services\LimitOrderMatcher`, `App\Services\MatchingService`.

## Sinh giá (Price Engine)

| Quy tắc | Giá trị mặc định | Khóa cấu hình |
|---|---|---|
| Chạy khi nào | Mỗi 30 giây, chỉ khi phiên mô phỏng mở | `market_mode` |
| Mã được cập nhật | Chỉ mã trạng thái "Đang giao dịch" | — |
| Biên dao động mỗi lần | Ngẫu nhiên đều trong ±1,1% giá hiện tại | `price_volatility` |
| Làm tròn | Theo bước giá HOSE: 10 đ (< 10.000), 50 đ (< 50.000), 100 đ | — |
| Giới hạn | Không vượt trần, không thấp hơn sàn của phiên (±7% giá tham chiếu) | — |
| Nguồn ghi nhận | "Giá mô phỏng (Price Engine)", lưu thời điểm cập nhật (BR-12) | — |

Mỗi lần chạy ghi một dòng vào `job_runs` với trạng thái `ok`, `skipped` (phiên đóng) hoặc `failed`.

## Khớp lệnh

| Loại | Điều kiện khớp | Giá khớp | Khối lượng |
|---|---|---|---|
| MP mua/bán | Khớp ngay khi đặt | Giá hiện tại | Toàn bộ |
| LO mua | Giá hiện tại ≤ giá đặt (xét ngay khi đặt và mỗi lần cập nhật giá) | Giá hiện tại | Tối đa `max_fill_per_tick` (1.000 cp) mỗi lần |
| LO bán | Giá hiện tại ≥ giá đặt (xét ngay khi đặt và mỗi lần cập nhật giá) | Giá hiện tại | Tối đa `max_fill_per_tick` (1.000 cp) mỗi lần |

- Lệnh đặt trước được xét trước (theo số hiệu lệnh).
- Giới hạn khối lượng mỗi lần mô phỏng thanh khoản có hạn, nên lệnh lớn sẽ qua trạng thái **Khớp một phần**.
- Lệnh mua LO giữ tiền theo giá đặt; khi khớp ở giá thấp hơn, phần chênh lệch được trả lại vào số dư khả dụng.
- Mỗi lệnh khớp trong một transaction riêng, khóa theo thứ tự: lệnh, mã, ví, holding. Lỗi ở một lệnh được ghi vào `job_runs.details` và không chặn các lệnh khác.

Phí mua được làm tròn lên theo từng lần khớp. Hệ thống tính lại số tiền cần giữ cho phần LO còn lại theo phí và giới hạn khớp hiện hành. Nếu tiền của chính lệnh cộng số dư khả dụng chưa đủ trả cho lần khớp và giữ cho phần còn lại, lệnh tiếp tục chờ. Hệ thống xét lại ở lần cập nhật sau. Người dùng vẫn có thể hủy phần còn chờ.

Nếu có lỗi khi xử lý một lệnh, tác vụ báo `failed` và lưu số lần khớp thành công cùng chi tiết lỗi. Lệnh `tradesim:prices` trả mã thoát khác 0.

## Hủy lệnh

- Chỉ chủ lệnh được hủy, và chỉ khi lệnh đang **Chờ khớp** hoặc **Khớp một phần** (`OrderPolicy::cancel`).
- Hủy chỉ tác động phần chưa khớp: trả lại toàn bộ tiền còn giữ (lệnh mua) hoặc cổ phiếu còn giữ (lệnh bán). Phần đã khớp và các giao dịch khớp giữ nguyên (BR-06).

## Chốt phiên

Từ thứ Hai đến thứ Sáu, tác vụ tự chạy khi kết thúc khoảng giao dịch muộn nhất trong `trading_sessions` (mặc định 14:45 giờ Việt Nam). Admin cũng có thể bấm **Chốt phiên ngay**.

1. Hủy phần chưa khớp của mọi lệnh LO còn mở.
2. Ghi giá hiện tại vào lịch sử với nguồn "Giá đóng cửa".
3. Giá đóng cửa thành giá tham chiếu phiên sau; tính lại trần/sàn ±7%; đặt lại tổng khối lượng về 0.

Chạy lại nhiều lần trong ngày vẫn an toàn: không còn lệnh để hủy, giá tham chiếu không đổi.

## Chạy trên máy phát triển

```bash
php artisan tradesim:prices                    # cập nhật một lần
php artisan tradesim:prices --times=10 --sleep=3   # 10 lần, cách nhau 3 giây (demo)
php artisan schedule:work                      # chạy theo lịch: giá mỗi 30 giây, chốt khi hết phiên cuối
php artisan tradesim:close-session             # chốt phiên ngay
```

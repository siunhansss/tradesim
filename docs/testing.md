# Kiểm thử phần mềm

## Chạy kiểm thử

```bash
php artisan test                       # toàn bộ unit + feature test (SQLite trong bộ nhớ)
composer lint                          # Pint (PSR-12)
composer analyse                       # Larastan cấp 5
composer test:coverage                 # cần pcov hoặc xdebug: đo độ bao phủ, kiểm tra app/Services >= 70%
php artisan tradesim:concurrency-test  # chỉ MySQL: 20 lệnh song song cho một tài khoản, kiểm tra không âm số dư
php artisan tradesim:seed-load --users=50 --orders=5000   # dữ liệu tải mục 8.4, kết thúc bằng đối soát
```

CI chạy tất cả các bước trên với MySQL 8.4 cho mỗi pull request (xem `docs/cicd.md`).

## Kết quả gần nhất

- 173 test, 1.332 assertion, tất cả đạt (MySQL 8.4 và SQLite).
- Độ bao phủ dòng lệnh: 93,7% toàn ứng dụng; `app/Services` 95,5% (ngưỡng mục 8.4: 70%).
- Larastan cấp 5: 0 lỗi. Pint: đạt. `composer audit`: không có lỗ hổng.
- Kiểm thử đồng thời trên MySQL: 20 lệnh mua song song, vốn chỉ đủ 3 lệnh → khớp đúng 3, số dư không âm, đối soát khớp.
- Dữ liệu tải trên MySQL 8.4 (Docker trên máy cá nhân): 20 mã, 50 nhà đầu tư, 5.000 lệnh qua OrderService trong khoảng 8 phút; 2.249 lệnh khớp, 555 chờ, 2.196 bị từ chối vì không đủ số dư (luồng hợp lệ khi người dùng đã giữ hết tiền cho lệnh chờ); đối soát khớp toàn bộ.

## Đối chiếu tiêu chí nghiệm thu (đặc tả mục 11)

| Tiêu chí | Test |
|---|---|
| Đăng ký nhận vốn ảo đúng một lần | `AuthTest`, `WalletLedgerTest` |
| Bảng giá đúng dữ liệu và thời điểm cập nhật | `MarketTest`, `MarketLiveTest` |
| Mua hợp lệ đổi số dư, holdings, lịch sử trong cùng nghiệp vụ | `OrderPlacementTest` |
| Mua vượt số dư bị từ chối, không đổi tài sản | `OrderPlacementTest` |
| Bán vượt cổ phiếu khả dụng bị từ chối | `OrderPlacementTest` |
| Hai yêu cầu đồng thời không dùng trùng số dư | `tradesim:concurrency-test` (CI, MySQL) |
| Hủy lệnh giải phóng phần chưa dùng, phần đã khớp còn trong lịch sử | `OrderCancelTest` |
| Gửi lại cùng yêu cầu không tạo giao dịch trùng | `OrderPlacementTest` (request_key) |
| Giá vốn, lãi/lỗ theo quy tắc; ví dụ mục 6.3 đúng tới 0 đồng | `FinanceCalculatorTest`, `PortfolioServiceTest` |
| Tổng tài sản = tiền + cổ phiếu; BR-15 | `PortfolioServiceTest`, `ReconcileTest`, `ApiTest` |
| Sổ dòng tiền: đầu kỳ + biến động = cuối kỳ | `WalletLedgerTest` |
| Chạy lại chụp ảnh danh mục không tạo trùng | `FinanceReportTest`, `AdminFinanceViewTest` |
| CSV trùng số liệu màn hình | `FinanceReportTest` |
| Không xem/xuất báo cáo của người khác | `FinanceReportTest`, `PermissionMatrixTest` |
| Đổi phí/thuế không đổi giao dịch cũ | `SettingTest` |
| Trader không vào được khu quản trị | `PermissionMatrixTest`, `AdminStockTest`, `AdminUserTest` |
| Admin quản lý mã và cấu hình | `AdminStockTest`, `SettingTest` |
| Log đủ để truy vết | `AuditLogPageTest`, `EventNotificationTest` |
| Phân biệt nguồn giá mô phỏng/lịch sử | `MarketTest`, `MarketLiveTest` |
| Cảnh báo giá kích hoạt đúng một lần, không chứa số dư | `WatchlistAlertTest`, `EventNotificationTest` |
| Thông báo khớp lệnh qua Event và Queue | `EventNotificationTest` |
| Phân quyền đầy đủ theo thiết kế mục 5.2 | `PermissionMatrixTest` |
| Chuyển trạng thái lệnh hợp lệ | `EnumRulesTest` |
| Lịch phiên, lịch sử phiên | `SettingTest`, `MarketSessionAndLoadTest` |

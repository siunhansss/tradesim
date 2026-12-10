# Changelog

Định dạng theo [Keep a Changelog](https://keepachangelog.com/vi/1.1.0/), phiên bản theo [Semantic Versioning](https://semver.org/lang/vi/).

## [Unreleased]

### Phân quyền, kiểm thử, CI/CD
- Middleware `role:admin` cho khu vực quản trị; `EnsureUserIsActive` đăng xuất ngay tài khoản bị khóa (thiết kế mục 5.3); `UserPolicy` (xem tài chính, điều chỉnh vốn, xóa tài khoản) và `ReportPolicy` (chỉ chủ tài khoản xem/xuất báo cáo).
- Header bảo mật HTTP: X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy, HSTS khi chạy HTTPS.
- Bảng `market_sessions`: lịch sử phiên theo ngày (mở, chốt, mở thủ công, số lần cập nhật giá, số lệnh hủy), hiển thị ở trang Cấu hình thị trường.
- Lệnh `tradesim:seed-load`: dữ liệu tải 50 người dùng, 5.000 lệnh qua OrderService, kết thúc bằng đối soát (mục 8.4).
- Test mới: ma trận phân quyền (khách/Trader/Admin/tài khoản khóa trên mọi trang và thao tác chính), quy tắc Enum chuyển trạng thái lệnh, lịch sử phiên, dữ liệu tải, header bảo mật.
- CI: `composer validate`, `composer audit`, độ bao phủ bằng pcov với ngưỡng `app/Services` ≥ 70%, dữ liệu tải 5.000 lệnh, build thử image Docker, lưu báo cáo JUnit/coverage.
- CD: dựng image và đẩy lên GitHub Container Registry; triển khai tự động bằng runner tự host qua `scripts/deploy.sh` (sao lưu CSDL, khởi động lại, kiểm tra `/up`). Phát hành GitHub Release theo tag từ CHANGELOG. Dependabot.
- Nâng `nesbot/carbon` lên 3.15.2 để vá CVE-2026-141398 và CVE-2026-140253.
- Tài liệu: `docs/design/permissions.md`, `docs/testing.md`, `docs/cicd.md`.

### Giao diện mới
- Logo TradeSim (SVG) và bộ favicon: `favicon.ico` (16/32/48), `favicon.svg`, PNG 16/32, `apple-touch-icon.png`, icon 192/512 và maskable, `site.webmanifest` (cài lên màn hình chính điện thoại). File `favicon.ico` cũ rỗng 0 byte nên trước đây tab trình duyệt không có icon.
- Bố cục mới: thanh bên có icon theo nhóm (cố định trên máy tính, trượt ra trên điện thoại), thanh trên có ô tìm mã nhanh (phím tắt `/`), trạng thái phiên, chuông thông báo, menu tài khoản; thanh điều hướng dưới đáy trên điện thoại.
- Hệ thống thiết kế dùng chung `public/css/tradesim.css`, `public/js/tradesim.js`; component Blade `x-page-head`, `x-stat`, `x-empty`.
- Font Be Vietnam Pro cho cả chữ số (chữ số thẳng cột) thay cho font monospace; cỡ chữ, ô nhập, nút lớn hơn, dễ bấm trên điện thoại.
- Chế độ sáng/tối (nhớ lựa chọn, theo cài đặt hệ thống lần đầu); biểu đồ đổi màu theo chế độ.
- Phiếu đặt lệnh: nút +/- theo bước giá và lô 100, chọn nhanh 25/50/75/100% khối lượng tối đa, điền nhanh giá Sàn/TC/Trần/hiện tại, hiển thị tổng tiền cần hoặc tiền thu về dự kiến.
- Bảng giá dạng danh sách gọn trên điện thoại; các bảng khác chuyển thành thẻ trên màn hình nhỏ; nút Mua/Bán nhanh ở Danh mục; lọc nhanh trạng thái ở Sổ lệnh.
- Thông báo kết quả thao tác dạng toast tự ẩn; hỏi xác nhận trước khi xóa/thu hồi; khóa nút gửi khi đang xử lý; hiện/ẩn mật khẩu; trạng thái trống có hướng dẫn thao tác tiếp.
- Danh sách mã cho ô tìm nhanh tải qua `/market/symbols` (JSON, cache 5 phút).
- Tinh chỉnh phong cách cho giống sản phẩm thật: nền trung tính, viền mảnh, bỏ ô icon màu, gradient và bóng đổ; font Inter; màu chỉ dùng cho biến động giá và nút chính; bảng giá dày đặc một mã một dòng; số trong thẻ tự co theo bề rộng thẻ (container query) để không tràn khi màn hình hẹp hoặc phóng to trình duyệt.

Rà soát toàn bộ mã nguồn theo Đặc tả nghiệp vụ v2.0 và Tài liệu thiết kế hệ thống (PLO2), bổ sung các phần còn thiếu.

### Thêm
- Phiên giao dịch theo lịch mục 6.2 (09:00–11:30, 13:00–14:45, thứ Hai–Sáu); cấu hình `market_mode` (`auto`/`open`/`closed`), lịch phiên, chu kỳ cập nhật giá và giờ chụp ảnh danh mục trong trang Cấu hình thị trường (UC24, UC27).
- Xác minh email và quên/đặt lại mật khẩu, email tiếng Việt gửi qua Queue; bắt buộc xác minh bật bằng `TRADESIM_REQUIRE_EMAIL_VERIFICATION` (UC03).
- Giới hạn tỷ trọng theo mã: ngưỡng riêng/ngưỡng chung, cảnh báo và yêu cầu xác nhận khi lệnh mua làm vượt ngưỡng, lưu `orders.over_limit_confirmed` (quy trình 5.9e, FR-21, UC20).
- REST API chỉ đọc `/api/v1/prices`, `/api/v1/portfolio` với token Laravel Sanctum (quyền `prices:read`, `portfolio:read`), trang quản lý token, tài liệu OpenAPI `docs/api/openapi.yaml` (FR-26, UC21).
- Bảng giá và trang chi tiết mã tự cập nhật giá không cần tải lại trang qua `/market/live` (FR-25, phương án dự phòng mục 10.4).
- Sự kiện `PricesUpdated` và `OrderCancelled`; listener thông báo khớp/hủy lệnh chạy qua Queue (lỗi vào `failed_jobs`, chạy lại được); `OrderFilled` ghi audit log (mục 14.3).
- Cảnh báo giá gửi cả email ngoài thông báo trong ứng dụng; job chỉ kiểm tra các mã vừa đổi giá (FR-24, quy trình 5.7).
- Đánh dấu đã đọc từng thông báo (UC19).
- Trang Tài chính: tổng quan tiền mặt, tiền giữ, khả dụng, lãi/lỗ, kiểm tra BR-15, giá trị thanh lý ước tính, bảng phân bổ kèm nguồn và thời điểm giá (quy trình 5.9a, BR-18).
- Cảnh báo giá cũ ở trang chi tiết mã, Danh mục và Tài chính (quy trình 5.2, 5.9a).
- Trang tổng quan Admin; Admin xem tài chính người dùng có ghi audit `admin.viewed_finance` (BR-17); điều chỉnh vốn bằng bút toán ADJUST có lý do (quy trình 5.8).
- Lệnh `tradesim:concurrency-test`: 20 lệnh song song trên MySQL, kiểm tra số dư/cổ phiếu không âm và đối soát (mục 8.4, issue #15).
- Cột `portfolio_snapshots.net_invested`, `job_runs.run_date`; chỉ mục `orders(user_id, created_at)`.
- Larastan cấp 5 (0 lỗi) và bước kiểm thử đồng thời trong CI; `docs/licenses.md`.

### Thay đổi
- `.env.example`: `APP_NAME=TradeSim`, `APP_LOCALE=vi` để cài mới hiển thị thông báo tiếng Việt.
- Model có khai báo `@property` và kiểu generic cho relationship.

### Sửa
- Nhật ký từ chối điều chỉnh vốn được ghi sau khi transaction rollback, không bị mất.

## [0.4.0] – 2026-12-06

Dừng thêm tính năng (feature freeze). Từ bản này chỉ sửa lỗi, kiểm thử và hoàn thiện tài liệu.

### Thêm
- Ảnh chụp danh mục cuối ngày: lệnh `tradesim:snapshot`, lịch 15:05, tự chụp khi chốt phiên; mỗi ngày một bản ghi (#16, BR-16).
- Trang Tài chính: biểu đồ tổng tài sản theo ngày, đỉnh tài sản, mức sụt giảm tối đa (MDD) (#16).
- Báo cáo tháng và xuất CSV (UTF-8, mở được bằng Excel); số liệu CSV trùng với màn hình (#17).
- Danh sách theo dõi và cảnh báo giá: thêm, sửa, bật/tắt, xóa; tối đa 20 cảnh báo đang bật (#18, BR-19).
- Kiểm tra cảnh báo qua Queue (`EvaluatePriceAlerts`, `ShouldBeUnique`); thông báo khớp lệnh qua Event `OrderFilled` + Listener; trang Thông báo (#19, BR-20).
- Đối soát dữ liệu: lệnh `tradesim:reconcile`, lịch 15:10, trang Admin; kiểm tra sổ cái, tiền giữ, nắm giữ và BR-15 (#20).
- Trang nhật ký kiểm toán cho Admin: lọc theo hành động, kết quả, người thực hiện, khoảng ngày; phân trang (#21).

### Thay đổi
- Lệnh LO đặt giá mua ≥ (hoặc bán ≤) giá hiện tại được khớp ngay khi đặt, tối đa 1.000 cp; phần còn lại chờ Price Engine.
- `schedule:work` tự xử lý hàng đợi mỗi phút, không cần mở thêm cửa sổ `queue:work`.

## [0.3.0] – 2026-11-29

Bản MVP: đủ luồng giao dịch đặt – khớp – hủy, sổ lệnh, sổ tiền, quản trị người dùng.

### Thêm
- Hủy lệnh và hủy phần chưa khớp của lệnh khớp một phần; giải phóng tiền hoặc cổ phiếu đang giữ; `OrderPolicy` (#10).
- Sổ lệnh và lịch sử giao dịch khớp: lọc theo mã, trạng thái, chiều, loại, khoảng ngày; sắp xếp; phân trang; tổng theo bộ lọc (#11).
- Chốt phiên: lệnh `tradesim:close-session`, lịch 14:45, nút cho Admin; hủy lệnh LO còn mở, giá đóng cửa thành giá tham chiếu mới (#12).
- Sổ dòng tiền: lọc theo kỳ và loại, số dư đầu kỳ, cuối kỳ, tiền vào, tiền ra, kiểm tra khớp, phân trang (#13).
- Quản lý người dùng cho Admin: thêm, sửa, khóa/mở, đổi vai trò, đặt lại mật khẩu, xóa có ràng buộc, tìm kiếm, lọc, sắp xếp, phân trang (#14).
- Price Engine: lệnh `tradesim:prices`, lịch chạy mỗi 30 giây, ghi lịch sử giá và `job_runs` (#5).
- Tự động khớp lệnh LO khi giá chạm giá đặt, tối đa 1.000 cp mỗi lần, có khớp một phần (#9).
- Trang cấu hình thị trường cho Admin: mở/đóng phiên, phí, thuế, vốn khởi tạo, biên dao động; nút chạy cập nhật giá; bảng tác vụ nền (#6).
- Trang danh mục: nắm giữ, giá vốn, lãi/lỗ, tỷ trọng, sắp xếp, biểu đồ phân bổ, vị thế đã bán hết (#8).
- Tài liệu quy tắc giá và khớp lệnh `docs/design/matching-rules.md`.

### Sửa
- `OrderController` nhận `OrderService` theo từng request để luôn dùng tỷ lệ phí mới nhất (BR-13).

## [0.2.0] – 2026-11-23

### Thêm
- Đặt lệnh MP và LO từ trang chi tiết mã; lệnh MP khớp ngay, lệnh LO giữ tiền hoặc cổ phiếu và chờ khớp (#3, #7).
- `OrderService`, `MatchingService`: transaction, khóa hàng, chống trùng `request_key`, ghi sổ tiền và audit log.
- `PortfolioService`: tổng tài sản, lãi/lỗ đã và chưa thực hiện, ROI, tỷ trọng; trang tổng quan hiển thị danh mục (#4).
- Trang hồ sơ: sửa họ tên, email; đổi mật khẩu (#2).
- Test đầu cuối chạy lại ví dụ mục 6.3 của đặc tả qua HTTP.

## [0.1.0] – 2026-11-29

### Thêm
- Mô hình dữ liệu: 15 bảng nghiệp vụ, migration, model, relationship, enum (ERD trong `docs/design`).
- Đăng ký, đăng nhập, đăng xuất; giới hạn 5 lần đăng nhập sai mỗi phút; khóa tài khoản.
- Phân quyền Trader/Admin bằng Gate; trang lỗi 403, 404, 419, 500 tiếng Việt.
- Ví ảo, cấp vốn khởi tạo một lần có khóa chống trùng.
- Bảng giá: tìm kiếm, lọc ngành, sắp xếp, phân trang; chi tiết mã có biểu đồ.
- Quản trị mã cổ phiếu: thêm, sửa, xóa có ràng buộc, tìm kiếm, lọc, sắp xếp, phân trang, audit log.
- Dữ liệu mẫu 20 mã, 30 phiên giá, tài khoản demo.
- `FinanceCalculator` theo mục 6.2 đặc tả, test bằng ví dụ mục 6.3.
- CI GitHub Actions (Pint + test trên MySQL 8.4), mẫu issue và pull request.

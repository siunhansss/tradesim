# Cơ chế phân quyền

Theo Tài liệu thiết kế hệ thống, mục 5. Hệ thống có hai vai trò (cột `users.role`, Enum `App\Enums\Role`) và hai trạng thái tài khoản (`active`, `locked`).

## Các lớp kiểm tra

| Lớp | Thành phần | Việc |
|---|---|---|
| Đăng nhập | middleware `auth`, `guest` | Chặn khách khỏi khu vực cần đăng nhập; người đã đăng nhập không vào lại trang đăng nhập/đăng ký |
| Trạng thái tài khoản | `EnsureUserIsActive` (nhóm `web`) | Tài khoản bị khóa bị đăng xuất ngay ở request kế tiếp, ghi audit `auth.forced_logout`; đăng nhập bằng tài khoản khóa bị từ chối |
| Xác minh email | `EnsureEmailIsVerifiedWhenRequired` | Bật bằng `TRADESIM_REQUIRE_EMAIL_VERIFICATION=true` |
| Vai trò | middleware `role:admin` (`EnsureRole`) | Chặn toàn bộ khu vực `/admin` với người không phải Admin |
| Gate | `admin`, `trade`, `view-report` | `trade`: Trader đang hoạt động (đặt lệnh, ví, danh mục, tài chính, theo dõi, token API); `admin`: Admin đang hoạt động; `view-report`: chỉ chủ tài khoản xem/xuất báo cáo |
| Policy theo tài nguyên | `OrderPolicy`, `PriceAlertPolicy`, `AllocationLimitPolicy`, `UserPolicy`, `ReportPolicy` | Chỉ chủ lệnh hủy lệnh còn mở; chỉ chủ cảnh báo/ngưỡng sửa, xóa; Admin xem tài chính người dùng (ghi audit, BR-17), điều chỉnh vốn ADJUST cho Trader, không tự xóa mình |
| Form Request | `PlaceOrderRequest`, `UserRequest`, ... | Kiểm tra dữ liệu và quyền ngay khi nhận request; Admin không tự hạ quyền hoặc tự khóa mình |
| Token API | Sanctum + `abilities:prices:read`, `abilities:portfolio:read` | Token chỉ đọc, theo quyền; `/portfolio` chỉ trả dữ liệu của chủ token |
| Giới hạn tần suất | `throttle` | Đăng nhập 5 lần/phút; đặt lệnh 30 lần/phút; API 60 lần/phút |

## Ma trận phân quyền

✔ được phép · ✘ không được (403 hoặc chuyển về đăng nhập) · (own) chỉ dữ liệu của chính mình

| Chức năng | Khách | Trader | Admin | Tài khoản bị khóa |
|---|---|---|---|---|
| Bảng giá, chi tiết mã | ✔ | ✔ | ✔ | bị đăng xuất |
| Đăng ký, đăng nhập, quên mật khẩu | ✔ | ✘ | ✘ | không đăng nhập được |
| Tổng quan, hồ sơ, thông báo | ✘ | ✔ (own) | ✔ (own) | ✘ |
| Đặt lệnh, hủy lệnh | ✘ | ✔ (own) | ✘ | ✘ |
| Sổ lệnh, giao dịch khớp, ví, danh mục | ✘ | ✔ (own) | Chỉ qua trang đối soát người dùng, có audit | ✘ |
| Tài chính, báo cáo tháng, CSV | ✘ | ✔ (own) | ✘ | ✘ |
| Theo dõi, cảnh báo giá, giới hạn tỷ trọng | ✘ | ✔ (own) | ✘ | ✘ |
| Token REST API | ✘ | ✔ (own) | ✘ | token bị từ chối (403) |
| Quản lý người dùng, mã cổ phiếu, cấu hình | ✘ | ✘ | ✔ | ✘ |
| Điều chỉnh vốn (ADJUST) | ✘ | ✘ | ✔ (chỉ cho Trader, có lý do) | ✘ |
| Mở/đóng phiên, chạy giá, chốt phiên, đối soát, audit log | ✘ | ✘ | ✔ | ✘ |

Ma trận này được kiểm thử tự động trong `tests/Feature/PermissionMatrixTest.php` (mỗi trang được thử với khách, Trader, Admin; thêm các thao tác ghi và tài khoản bị khóa).

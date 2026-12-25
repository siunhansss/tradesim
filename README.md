<p align="center"><img src="public/images/logo-full.svg" alt="TradeSim" height="64"></p>

# TradeSim

Ứng dụng web mô phỏng đầu tư chứng khoán và quản lý danh mục tài chính bằng **tiền ảo**, xây dựng với Laravel 13. Đồ án học phần Phần mềm nguồn mở nâng cao.

> TradeSim chỉ phục vụ học tập. Không nhận tiền thật, không nạp/rút, không gửi lệnh đến công ty chứng khoán. Giá cổ phiếu là dữ liệu mô phỏng.

## Tính năng

| Phân hệ | Trạng thái |
|---|---|
| M01 Đăng ký, đăng nhập, đăng xuất, phân quyền Trader/Admin, giới hạn đăng nhập sai | Có (v0.1.0) |
| M02 Bảng giá: tìm kiếm, lọc ngành, sắp xếp, phân trang; chi tiết mã và biểu đồ | Có (v0.1.0) |
| M03 Ví ảo, cấp vốn khởi tạo một lần, sổ dòng tiền có lọc kỳ, số dư đầu/cuối kỳ | Có (v0.3.0) |
| M10 Quản lý mã cổ phiếu: thêm, sửa, xóa, tìm kiếm, lọc, sắp xếp, phân trang, audit log | Có (v0.1.0) |
| M04 Đặt lệnh MP/LO, khớp lệnh MP ngay, khớp LO theo Price Engine, khớp một phần | Có (v0.3.0) |
| M04 Hủy lệnh, sổ lệnh và lịch sử giao dịch có lọc, sắp xếp, phân trang; chốt phiên | Có (v0.3.0) |
| M05 Danh mục: giá vốn, lãi/lỗ, tỷ trọng, biểu đồ phân bổ | Có (v0.3.0) |
| M06 Tài chính: biểu đồ tổng tài sản, MDD, ảnh chụp cuối ngày, báo cáo tháng, xuất CSV | Có (v0.4.0) |
| M10 Cấu hình thị trường, chạy cập nhật giá, chốt phiên; CRUD người dùng | Có (v0.3.0) |
| M09 Watchlist, cảnh báo giá (Queue), thông báo khớp lệnh (Event, Notification) | Có (v0.4.0) |
| M10 Đối soát dữ liệu, nhật ký kiểm toán | Có (v0.4.0) |
| M01 Xác minh email, quên/đặt lại mật khẩu (UC03) | Có (Unreleased) |
| M02 Phiên giao dịch theo lịch 09:00–11:30, 13:00–14:45 (T2–T6), Admin mở/đóng thủ công khi demo | Có (Unreleased) |
| M02/M09 Bảng giá tự cập nhật không cần tải lại trang, cảnh báo giá cũ | Có (Unreleased) |
| M06 Tổng quan tài sản, phân bổ có nguồn/thời điểm giá, giới hạn tỷ trọng theo mã (5.9e) | Có (Unreleased) |
| M09 Thông báo khớp/hủy lệnh qua Event + Queue, cảnh báo giá trong ứng dụng và email | Có (Unreleased) |
| M09 REST API chỉ đọc (Sanctum), tài liệu OpenAPI | Có (Unreleased) |
| M10 Trang tổng quan Admin, xem tài chính người dùng có audit (BR-17), bút toán ADJUST | Có (Unreleased) |

## Học tập

Tài khoản Trader vào **Học tập** từ thanh bên hoặc trang Tổng quan. Trên điện thoại, chọn **Thêm → Học tập**. Có thể học cả khi thị trường đóng. Mỗi bài có một ví dụ, liên kết thực hành và ba câu trắc nghiệm. Hệ thống chấm trên máy chủ, giải thích từng đáp án và ghi nhận hoàn thành khi điểm cao nhất đạt ít nhất 2/3. Nộp bài không tạo lệnh hay thay đổi ví.

Admin vào **Quản lý → Bài học và câu hỏi** để thêm, sửa, ẩn hoặc công bố bài. Thứ tự nhỏ hơn xuất hiện trước. Khi thay đổi đề hoặc lời giải, hệ thống giữ các lần làm cũ và chỉ tính tiến độ cho phiên bản mới. Đổi tiêu đề, thứ tự hoặc ẩn rồi mở lại bài giữ nguyên tiến độ.

Lộ trình mặc định có **18 bài, 54 câu hỏi**. Sau 8 bài nhập môn, 10 bài thực hành hướng dẫn đổi khung nến, kiểm tra lô và bước giá, đọc cảnh báo, tính tiền khả dụng, xử lý lệnh khớp từng phần, tính giá vốn, phân biệt lãi lỗ đã và chưa thực hiện, lập kế hoạch học phí, tính mức phục hồi và đọc báo cáo tháng khi vốn thay đổi.

Khi nâng cấp, chạy `php artisan migrate`. Hệ thống giữ nguyên 8 bài cũ và các lượt làm, rồi thêm nội dung từ `database/data/lessons-v2.json`. Người đã hoàn thành 8/8 bài sẽ thấy 8/18 và có thể tiếp tục từ bài 9 nếu lộ trình chưa được tùy chỉnh. Không cần tạo lại cơ sở dữ liệu hay chạy lại seeder. Kiểm thử riêng bằng `php artisan test --filter=LearningTest`.

Nội dung nhập môn tham khảo [Investor.gov về cổ phiếu](https://www.investor.gov/introduction-investing/investing-basics/investment-products/stocks), [phân bổ và đa dạng hóa](https://www.investor.gov/introduction-investing/getting-started/asset-allocation), [FINRA về ngân sách](https://syndication.finra.org/content/financial-tips-new-investors) và [cách đọc nến của Schwab](https://welcome.schwab.com/content/introduction-to-thinkorswim-web). Ví dụ đặt lệnh, phí và thuế dùng [quy tắc mô phỏng của TradeSim](docs/design/matching-rules.md).

## Yêu cầu hệ thống

- PHP 8.4 trở lên (dự án khóa ở PHP 8.4 trong composer.json), Composer 2
- Một trong: SQLite (có sẵn, nhanh nhất), MySQL 8.4 / MariaDB 11.4, hoặc Docker (Laravel Sail)
- Không cần Node.js: giao diện dùng Bootstrap 5 và Chart.js qua CDN

## Cài đặt

```bash
git clone https://github.com/siunhansss/tradesim.git
cd tradesim
composer install
cp .env.example .env
php artisan key:generate
```

Chọn một cách cấu hình CSDL:

**Cách 1 – SQLite (thử nhanh trên máy cá nhân).** Giữ `DB_CONNECTION=sqlite` trong `.env`, rồi tạo file CSDL:

```bash
touch database/database.sqlite        # Windows PowerShell: ni database/database.sqlite
```

**Cách 2 – MySQL trên máy (Laragon, XAMPP...).** Tạo CSDL `tradesim` (utf8mb4) rồi sửa `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tradesim
DB_USERNAME=root
DB_PASSWORD=
```

**Cách 3 – Docker với Laravel Sail (giống môi trường CI).**

```bash
php artisan sail:install --with=mysql,mailpit
./vendor/bin/sail up -d
# sau đó thay "php artisan" bằng "./vendor/bin/sail artisan" ở các lệnh bên dưới
```

Tạo bảng, dữ liệu mẫu và chạy:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Mở http://127.0.0.1:8000

### Cho giá chạy

Giá chỉ thay đổi khi Price Engine chạy. Mở thêm một cửa sổ terminal:

```bash
php artisan schedule:work                         # giá theo chu kỳ cấu hình (mặc định 30 giây), khớp LO,
                                                  # hàng đợi (cảnh báo, thông báo, email) mỗi phút,
                                                  # chốt khi hết phiên cuối (mặc định 14:45), ảnh chụp theo giờ cấu hình (15:05), đối soát 15:10
# hoặc chạy tay khi demo:
php artisan tradesim:prices --times=10 --sleep=3
```

Phiên mô phỏng mặc định mở theo lịch **09:00–11:30 và 13:00–14:45, thứ Hai đến thứ Sáu** (giờ Việt Nam, mục 6.2 của đặc tả); ngoài phiên lệnh mới bị từ chối và giá không đổi. Khi demo ngoài giờ, Admin vào **Quản trị → Cấu hình thị trường** chọn *Mở thủ công (demo)* và có thể giảm chu kỳ cập nhật giá còn 5 giây. Admin cũng có nút **Chạy cập nhật giá** và **Chốt phiên**. Quy tắc giá và khớp lệnh: `docs/design/matching-rules.md`.

#### Giám sát cập nhật giá

Trong **Quản trị → Cấu hình thị trường**, kiểm tra tín hiệu của bộ lập lịch, khóa chống chạy trùng và thời gian cập nhật thành công. Trang làm mới riêng phần giám sát, lịch sử phiên và 10 tác vụ gần nhất mỗi 5 giây khi đang mở. Nhãn **Tự động** dành cho lịch mới, **Artisan** dành cho lệnh chạy tay và các lượt Artisan cũ. Cột tự động chỉ tính lượt thành công có ít nhất một mã được cập nhật.

- Nếu chưa có tín hiệu, kiểm tra `php artisan schedule:work` và chờ qua đầu phút kế tiếp. Khi phiên mở, trang cảnh báo nếu mất tín hiệu quá 20 giây hoặc quá hạn cập nhật 20 giây. Chạy giá thủ công không thay thế tín hiệu của bộ lập lịch.
- Khóa lịch giá tự hết hạn sau 60 giây. Lịch, Admin và lệnh chạy tay dùng chung một khóa xử lý 60 giây. Khi xử lý nhiều lệnh, hệ thống gia hạn khóa khi có tiến triển. Nếu tiến trình bị ngắt, lịch có thể chạy lại sau khi khóa hết hạn và tới chu kỳ tiếp theo. Không cần xóa khóa của các tác vụ khác.
- Khi nâng cấp, dừng bộ lập lịch cũ, đợi lượt đang chạy hoàn tất rồi khởi động lại `php artisan schedule:work`. Ứng dụng web và bộ lập lịch cần dùng chung CSDL và cache (mặc định `CACHE_STORE=database`). Không cần migration mới cho phần giám sát.

#### Biểu đồ giá

Trong **Bảng giá → chọn mã → Diễn biến giá**, bấm **Đường** hoặc **Nến Nhật**. Biểu đồ đường hiển thị tối đa 60 giá gần nhất. Nến gộp các mức giá đã ghi nhận trong từng khoảng theo giờ Việt Nam (1, 5, 15 phút, 1 giờ, 1 ngày hoặc 1 tuần từ thứ Hai). Chạm, rê chuột hoặc nhấn ← → để đọc giá mở, cao, thấp, đóng. Trình duyệt nhớ lựa chọn khi mở lại trang.

Bảng giá, phiếu lệnh và hai biểu đồ dùng chung chu kỳ cập nhật của Admin. Trang đang mở nhận chu kỳ mới ở lần lấy giá thành công tiếp theo. Ví dụ với chu kỳ 5 giây, nến 1 phút cập nhật nhiều lần trước khi sang phút mới. Cần mở phiên và chạy bộ lập lịch để có giá mới.

Hệ thống dùng tối đa 720 mẫu gần nhất để vẽ tối đa 60 nến. Khi trở lại tab, trang lấy bù dữ liệu trong giới hạn này. Khoảng trống không sinh nến. Dữ liệu mẫu chỉ có một giá mỗi ngày nên có thể chọn khung tuần để xem nhiều giá trong cùng một nến. Nếu cả cửa sổ dữ liệu nằm trong một nến chưa đủ lịch sử, biểu đồ có ghi chú.

Giá MP và nút **Giá hiện tại** trên phiếu đặt lệnh cập nhật theo bảng giá. Giá LO đã nhập được giữ nguyên. Mỗi lần cập nhật gửi giá và thời điểm tương ứng đến hàng đợi để kiểm tra cảnh báo, kể cả khi giá đã thay đổi lúc worker xử lý.

ROI tháng = (tài sản cuối kỳ − tài sản đầu kỳ − thay đổi vốn đầu tư ròng) / tài sản đầu kỳ × 100%. Báo cáo và CSV dùng cùng hai mốc chụp danh mục. Nếu thiếu mốc cuối kỳ hoặc tài sản đầu kỳ bằng 0, ROI để trống.

### Biến môi trường riêng của TradeSim

| Biến | Mặc định | Ý nghĩa |
|---|---|---|
| `TRADESIM_DEFAULT_MARKET_MODE` | `auto` | Trạng thái phiên khi cài mới: `auto` (theo lịch), `open`, `closed` |
| `TRADESIM_REQUIRE_EMAIL_VERIFICATION` | `false` | Bắt buộc xác minh email trước khi giao dịch. Bật khi đã cấu hình gửi mail (Mailpit khi phát triển) |
| `TRADESIM_DISPLAY_TIMEZONE` | `Asia/Ho_Chi_Minh` | Múi giờ hiển thị; CSDL lưu UTC |

Email (xác minh, đặt lại mật khẩu, cảnh báo giá) gửi qua Queue; khi phát triển đặt `MAIL_MAILER=log` hoặc dùng Mailpit của Sail. Job lỗi nằm trong bảng `failed_jobs`, chạy lại bằng `php artisan queue:retry all`.

### REST API chỉ đọc

Trader tạo token ở menu tài khoản → **Token API** (`/api-tokens`), chọn quyền `prices:read` và/hoặc `portfolio:read`.

```bash
curl -H "Authorization: Bearer <token>" -H "Accept: application/json" http://127.0.0.1:8000/api/v1/prices?symbols=HPG,FPT
curl -H "Authorization: Bearer <token>" -H "Accept: application/json" http://127.0.0.1:8000/api/v1/portfolio
```

Tài liệu OpenAPI 3: [`docs/api/openapi.yaml`](docs/api/openapi.yaml), phục vụ tại `/api/v1/openapi.yaml`. Giới hạn 60 yêu cầu/phút.

### Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | admin@tradesim.test | admin12345 |
| Nhà đầu tư | minhanh@tradesim.test | trader12345 |
| Nhà đầu tư | quanghuy@tradesim.test | trader12345 |

Dữ liệu mẫu gồm 20 mã cổ phiếu với 30 phiên giá lịch sử do nhóm tự sinh (không phải giá thị trường thật), 30 tài khoản Trader để thử phân trang.

## Kiểm thử

```bash
php artisan test                           # toàn bộ test (SQLite trong bộ nhớ)
vendor/bin/pint --test                     # kiểm tra định dạng mã (PSR-12)
vendor/bin/phpstan analyse                 # Larastan cấp 5
composer test:coverage                     # độ bao phủ (cần pcov/xdebug), app/Services >= 70%
php artisan tradesim:seed-load --users=50 --orders=5000   # dữ liệu tải mục 8.4
php artisan tradesim:concurrency-test      # chỉ trên MySQL: 20 lệnh song song, kiểm tra số dư không âm và đối soát (mục 8.4)
```

Kiểm thử JavaScript của phiếu lệnh, cập nhật giá và biểu đồ với Node.js 22 trở lên bằng `node --test tests/Js/*.test.mjs`. Không cần cài gói npm.

CI trên GitHub Actions kiểm thử PHP với MySQL 8.4 cho mỗi pull request, kèm đo độ bao phủ (`app/Services` ≥ 70%), kiểm tra thư viện và dữ liệu tải 1.000 lệnh. Chi tiết và đối chiếu tiêu chí nghiệm thu: [docs/testing.md](docs/testing.md).

## CI/CD và phân quyền

- CI/CD: [docs/cicd.md](docs/cicd.md): CI (Pint, Larastan, test trên MySQL, coverage, audit, build Docker), CD (đẩy image lên GitHub Container Registry, tự triển khai bằng runner tự host qua `scripts/deploy.sh` có sao lưu CSDL), phát hành theo tag, Dependabot.
- Phân quyền: [docs/design/permissions.md](docs/design/permissions.md): vai trò Trader/Admin, middleware `role:admin`, Gate, Policy, khóa tài khoản, token API, ma trận phân quyền có test tự động.

## Cấu trúc mã

| Thư mục | Nội dung |
|---|---|
| `app/Enums` | Vai trò, trạng thái lệnh, loại bút toán... |
| `app/Models` | Model Eloquent và relationship |
| `app/Services` | Nghiệp vụ: `OrderService`, `MatchingService`, `PriceEngine`, `PortfolioService`, `ReportService`, `AllocationGuard`, `WalletService`, `FinanceCalculator`... |
| `app/Events`, `app/Listeners`, `app/Jobs` | `PricesUpdated`, `OrderFilled`, `OrderCancelled`; listener chạy qua Queue; `EvaluatePriceAlerts` |
| `app/Http/Controllers/Api/V1` | REST API chỉ đọc (Sanctum) |
| `app/Http/Controllers` | Controller mỏng, gọi Service |
| `app/Http/Requests` | Kiểm tra dữ liệu nhập (Form Request) |
| `resources/views` | Giao diện Blade, layout chung `layouts/app.blade.php` |
| `lang/vi` | Thông báo tiếng Việt |
| `docs/design` | ERD, use case, sơ đồ chức năng, sơ đồ tuần tự, danh sách route |
| `docs/plan.md`, `docs/backlog.md` | Kế hoạch và phân công |

## Đóng góp

Xem [CONTRIBUTING.md](CONTRIBUTING.md). Mọi thay đổi vào `main` đi qua pull request có review.

## Giấy phép

Mã nguồn phát hành theo [giấy phép MIT](LICENSE). Các thư viện sử dụng (Laravel, Sanctum, Bootstrap, Chart.js, Larastan) đều theo giấy phép MIT; chi tiết ở [docs/licenses.md](docs/licenses.md).

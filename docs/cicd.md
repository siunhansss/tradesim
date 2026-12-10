# CI/CD

## CI – `.github/workflows/ci.yml`

Chạy cho mỗi pull request và mỗi lần đẩy lên `main`:

| Job | Bước |
|---|---|
| Chất lượng mã | `composer validate --strict`, `composer install`, `composer audit` (lỗ hổng thư viện), Pint (PSR-12), Larastan cấp 5 |
| Kiểm thử trên MySQL 8.4 | Toàn bộ test kèm độ bao phủ (pcov) → kiểm tra `app/Services` ≥ 70% (`scripts/coverage-check.php`) → `migrate:fresh --seed` → kiểm thử đồng thời 20 lệnh → dữ liệu tải 50 người dùng, 1.000 lệnh và đối soát (đo hiệu năng chạy tay với 5.000 lệnh). Báo cáo JUnit và coverage lưu ở artifact `test-reports` |
| Build thử image Docker | Đảm bảo Dockerfile luôn build được |

Nhánh `main` nên bật bảo vệ (Settings → Branches): bắt buộc 3 job trên xanh và có ít nhất một lượt review (đặc tả mục 13.2).

## CD – `.github/workflows/cd.yml`

1. Khi CI trên `main` xanh, hoặc khi gắn tag `v*`: dựng image Docker và đẩy lên GitHub Container Registry `ghcr.io/<owner>/<repo>` với tag `sha-<7 ký tự>`, `latest` (main) và `x.y.z` (tag phát hành).
2. Triển khai tự động lên máy chủ (tùy chọn) bằng runner tự host:
   - Trên máy chủ chạy Docker (máy đang phục vụ link public), cài GitHub Actions runner: Settings → Actions → Runners → New self-hosted runner, gắn nhãn `tradesim`. Đặt thư mục làm việc của runner trùng thư mục dự án có file `.env` production.
   - Settings → Secrets and variables → Actions → Variables: `DEPLOY_ENABLED=true`, `PUBLIC_URL=https://<tên-miền>`, tùy chọn `BACKUP_DIR`.
   - Tạo environment `production` (có thể yêu cầu người duyệt trước khi triển khai).
   - Job `deploy` chạy `scripts/deploy.sh`: sao lưu CSDL → kéo image vừa dựng → khởi động lại (web tự chạy migrate) → kiểm tra `/up` → kiểm tra từ Internet.
3. Không bật runner thì CD dừng ở bước đẩy image; triển khai tay trên máy chủ:

```bash
scripts/deploy.sh                                            # build tại máy
TRADESIM_IMAGE=ghcr.io/<owner>/<repo>:sha-abc1234 scripts/deploy.sh   # dùng image do CD dựng
```

Khôi phục khi có sự cố: `docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < ../tradesim-backups/<file>.sql` rồi triển khai lại image trước đó.

## Phát hành – `.github/workflows/release.yml`

Gắn tag `vX.Y.Z` (Semantic Versioning) → tạo GitHub Release, nội dung lấy từ mục `## [X.Y.Z]` của `CHANGELOG.md`.

## Dependabot – `.github/dependabot.yml`

Mỗi tuần mở pull request cập nhật thư viện Composer và GitHub Actions; mỗi tháng kiểm tra image Docker gốc.

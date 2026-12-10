#!/usr/bin/env bash
# Triển khai TradeSim bằng Docker Compose (dùng cho CD trên runner tự host và chạy tay).
#
#   scripts/deploy.sh                          # build image tại máy rồi khởi động lại
#   TRADESIM_IMAGE=ghcr.io/<owner>/tradesim:sha-abc1234 scripts/deploy.sh   # kéo image do CD dựng sẵn
#
# Các bước: sao lưu CSDL -> lấy/build image -> khởi động lại (web tự chạy migrate) -> kiểm tra /up
# -> nếu lỗi thì báo và giữ bản sao lưu để khôi phục. Chỉ giữ 14 bản sao lưu gần nhất.
set -euo pipefail

cd "$(dirname "$0")/.."
BACKUP_DIR="${BACKUP_DIR:-../tradesim-backups}"
HEALTH_URL="${HEALTH_URL:-http://127.0.0.1:8081/up}"
STAMP="$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BACKUP_DIR"

if docker compose ps --status running mysql >/dev/null 2>&1 && [ -n "$(docker compose ps -q mysql)" ]; then
    echo "[deploy] Sao lưu CSDL -> $BACKUP_DIR/tradesim-$STAMP.sql"
    docker compose exec -T mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines "$MYSQL_DATABASE" 2>/dev/null' \
        > "$BACKUP_DIR/tradesim-$STAMP.sql"
    if [ ! -s "$BACKUP_DIR/tradesim-$STAMP.sql" ]; then
        echo "[deploy] Sao lưu rỗng, dừng triển khai." >&2
        exit 1
    fi
else
    echo "[deploy] MySQL chưa chạy, bỏ qua sao lưu (lần cài đầu tiên)."
fi

if [ -n "${TRADESIM_IMAGE:-}" ]; then
    echo "[deploy] Kéo image $TRADESIM_IMAGE"
    docker compose pull web scheduler queue
    docker compose up -d --no-build
else
    echo "[deploy] Build image tại máy"
    docker compose build
    docker compose up -d
fi

echo "[deploy] Chờ ứng dụng sẵn sàng tại $HEALTH_URL"
for _ in $(seq 1 60); do
    if curl -fsS "$HEALTH_URL" >/dev/null 2>&1; then
        echo "[deploy] Thành công."
        ls -1t "$BACKUP_DIR"/tradesim-*.sql 2>/dev/null | tail -n +15 | xargs -r rm -f --
        exit 0
    fi
    sleep 3
done

echo "[deploy] Ứng dụng không phản hồi /up sau 3 phút. Xem log: docker compose logs web --tail=100" >&2
echo "[deploy] Bản sao lưu trước triển khai: $BACKUP_DIR/tradesim-$STAMP.sql" >&2
exit 1

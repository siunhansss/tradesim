#!/bin/sh
# Entrypoint chung cho web / scheduler / queue.
# - web (CMD apache2-foreground): chờ DB, migrate, cache, storage:link, seed lần đầu.
# - scheduler/queue: chờ DB và chờ web migrate xong rồi mới chạy lệnh.
set -e
cd /var/www/html

as_www() {
    if [ "$(id -u)" = "0" ]; then
        runuser -u www-data -- "$@"
    else
        "$@"
    fi
}

# Chạy một câu SQL (tham số $1, có thể rỗng) bằng PDO theo thông số trong .env; in kết quả cột đầu.
# Thoát mã 1 nếu không kết nối/truy vấn được.
db_query() {
    php -r '
        $e = [];
        foreach (file("/var/www/html/.env", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
            if ($l[0] === "#" || !str_contains($l, "=")) continue;
            [$k, $v] = explode("=", $l, 2); $e[trim($k)] = trim($v, " \"\x27");
        }
        try {
            $pdo = new PDO("mysql:host={$e["DB_HOST"]};port=" . ($e["DB_PORT"] ?? 3306) . ";dbname={$e["DB_DATABASE"]}", $e["DB_USERNAME"], $e["DB_PASSWORD"], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            if ($argv[1] !== "") echo $pdo->query($argv[1])->fetchColumn();
            exit(0);
        } catch (Throwable $t) { exit(1); }' -- "$1"
}

wait_for_db() {
    echo "[entrypoint] Chờ MySQL tại ${DB_HOST:-mysql}..."
    i=0
    until db_query "" 2>/dev/null; do
        i=$((i + 1))
        if [ "$i" -ge 90 ]; then echo "[entrypoint] Hết thời gian chờ MySQL"; exit 1; fi
        sleep 2
    done
    echo "[entrypoint] MySQL sẵn sàng."
}

wait_for_db

if [ "$1" = "apache2-foreground" ]; then
    as_www php artisan migrate --force
    as_www php artisan config:cache
    as_www php artisan route:cache
    as_www php artisan view:cache
    [ -L public/storage ] || php artisan storage:link

    # Seed dữ liệu demo chỉ khi bảng users còn rỗng (lần chạy đầu).
    # Chỉ seed khi đếm được chắc chắn là 0; lỗi truy vấn thì bỏ qua để không seed trùng.
    USERS=$(db_query "SELECT COUNT(*) FROM users" 2>/dev/null || echo "?")
    if [ "$USERS" = "0" ]; then
        echo "[entrypoint] Bảng users rỗng -> seed dữ liệu demo."
        as_www php artisan db:seed --force
    fi
else
    # Worker: đợi web chạy migrate xong (không còn migration Pending).
    i=0
    until php artisan migrate:status 2>/dev/null | grep -q "Ran" && ! php artisan migrate:status 2>/dev/null | grep -q "Pending"; do
        i=$((i + 1))
        if [ "$i" -ge 90 ]; then echo "[entrypoint] Hết thời gian chờ migrate"; exit 1; fi
        sleep 2
    done
    php artisan config:cache >/dev/null
fi

exec "$@"

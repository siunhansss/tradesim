<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Enums\StockStatus;
use App\Enums\UserStatus;
use App\Models\Holding;
use App\Models\MarketSetting;
use App\Models\Order;
use App\Models\Stock;
use App\Models\User;
use App\Models\Wallet;
use App\Services\OrderService;
use App\Services\ReconciliationService;
use App\Services\WalletService;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Str;

/**
 * Kiểm thử đồng thời (mục 8.4, tiêu chí mục 11, BR-02, BR-05): gửi N lệnh song song bằng N tiến trình PHP
 * cho CÙNG một tài khoản, rồi kiểm tra số dư/cổ phiếu không âm và chạy đối soát.
 *
 * Phải chạy trên MySQL/MariaDB (SQLite khóa cả file nên không kiểm tra được khóa hàng).
 *   php artisan tradesim:concurrency-test --orders=20
 */
class ConcurrencyTest extends Command
{
    protected $signature = 'tradesim:concurrency-test
        {--orders=20 : Số yêu cầu đặt lệnh gửi song song}
        {--force : Cho phép chạy ở môi trường production}';

    protected $description = 'Gửi song song nhiều lệnh cho một tài khoản thử nghiệm, kiểm tra số dư không âm và đối soát';

    public function handle(ReconciliationService $reconcile, WalletService $wallets): int
    {
        $driver = config('database.connections.'.config('database.default').'.driver');
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->error("Cần MySQL/MariaDB để kiểm tra khóa hàng (đang dùng {$driver}).");

            return self::FAILURE;
        }
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Lệnh tạo tài khoản thử nghiệm; thêm --force nếu thật sự muốn chạy ở production.');

            return self::FAILURE;
        }

        $n = max(2, (int) $this->option('orders'));
        $stock = Stock::query()->where('status', StockStatus::Active->value)->orderBy('id')->first();
        if (! $stock) {
            $this->error('Không có mã đang giao dịch. Chạy db:seed trước.');

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => 'Kiểm thử đồng thời',
            'email' => 'concurrency-'.Str::lower(Str::random(8)).'@tradesim.test',
            'password' => Str::random(32),
            'role' => Role::Trader,
            'status' => UserStatus::Active,
        ]);
        $wallets->openWithInitialCapital($user);
        $capital = MarketSetting::initialCapital();

        // Mỗi lệnh mua tốn ~30% vốn: nếu khóa hàng sai, nhiều hơn 3 lệnh sẽ khớp và số dư âm.
        $quantity = max(100, intdiv((int) ($capital * 0.3 / $stock->last_price), 100) * 100);
        $previousMode = MarketSetting::mode();
        MarketSetting::put('market_mode', MarketSetting::MODE_OPEN);

        $this->info("Gửi {$n} lệnh mua MP {$quantity} {$stock->symbol} song song cho {$user->email}...");

        try {
            $buys = Concurrency::run($this->tasks('buy', $user->id, $stock->id, $quantity, $n));

            // Bán song song: tổng yêu cầu bán gấp đôi số cổ phiếu đang có.
            $held = (int) Holding::query()->where('user_id', $user->id)->where('stock_id', $stock->id)->value('quantity');
            $sellQty = max(100, intdiv(intdiv($held * 2, $n), 100) * 100);
            $sells = $held > 0 ? Concurrency::run($this->tasks('sell', $user->id, $stock->id, $sellQty, $n)) : [];
        } finally {
            MarketSetting::put('market_mode', $previousMode);
        }

        $wallet = Wallet::query()->where('user_id', $user->id)->firstOrFail();
        $holding = Holding::query()->where('user_id', $user->id)->where('stock_id', $stock->id)->first();
        $filledBuys = count(array_filter($buys, fn ($s) => $s === OrderStatus::Filled->value));
        $filledSells = count(array_filter($sells, fn ($s) => $s === OrderStatus::Filled->value));

        $this->table(['Chỉ tiêu', 'Giá trị'], [
            ['Lệnh mua khớp / gửi', "{$filledBuys} / {$n}"],
            ['Lệnh bán khớp / gửi', $sells ? "{$filledSells} / {$n}" : '—'],
            ['Tổng lệnh ghi nhận', Order::query()->where('user_id', $user->id)->count()],
            ['Số dư', $wallet->balance],
            ['Tiền giữ', $wallet->reserved],
            ['Cổ phiếu còn lại', $holding->quantity ?? 0],
        ]);

        $result = $reconcile->run('artisan:concurrency-test');
        $mine = array_values(array_filter($result['issues'], fn ($i) => str_contains($i, $user->email)));

        // Khóa tài khoản thử nghiệm; giữ lại lịch sử để đối soát (BR-06), không xóa.
        $user->update(['status' => UserStatus::Locked]);

        $ok = $wallet->balance >= 0 && $wallet->available() >= 0 && ($holding?->availableQuantity() ?? 0) >= 0 && $mine === [];
        if (! $ok) {
            $this->error('KHÔNG ĐẠT: '.($mine ? implode(' | ', $mine) : 'số dư hoặc cổ phiếu âm'));

            return self::FAILURE;
        }

        $this->info('ĐẠT: không âm số dư/cổ phiếu, đối soát khớp cho tài khoản thử nghiệm (đã khóa tài khoản sau khi chạy).');

        return self::SUCCESS;
    }

    /**
     * Mỗi tác vụ chạy trong một tiến trình PHP riêng (Concurrency, driver process).
     *
     * @return list<Closure(): string>
     */
    private function tasks(string $side, int $userId, int $stockId, int $quantity, int $n): array
    {
        $tasks = [];
        for ($i = 1; $i <= $n; $i++) {
            $key = "concurrency-{$side}-{$i}";
            $tasks[] = static function () use ($side, $userId, $stockId, $quantity, $key): string {
                $placement = app(OrderService::class)->place(User::query()->findOrFail($userId), Stock::query()->findOrFail($stockId), [
                    'side' => $side, 'type' => 'MP', 'quantity' => $quantity, 'request_key' => $key,
                ]);

                return $placement->order->status->value;
            };
        }

        return $tasks;
    }
}

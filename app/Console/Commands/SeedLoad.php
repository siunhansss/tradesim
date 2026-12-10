<?php

namespace App\Console\Commands;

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
use Database\Seeders\StockSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Dữ liệu tải để đo chỉ tiêu mục 8.4: 20 mã, 50 người dùng, 5.000 lệnh.
 * Lệnh đi qua OrderService như người dùng thật (giữ tiền, khớp, bút toán), nên số liệu nhất quán
 * và đối soát được. Chạy: php artisan tradesim:seed-load --users=50 --orders=5000
 */
class SeedLoad extends Command
{
    protected $signature = 'tradesim:seed-load
        {--users=50 : Tổng số nhà đầu tư cần có}
        {--orders=5000 : Số lệnh tạo thêm}
        {--force : Cho phép chạy ở môi trường production}';

    protected $description = 'Tạo dữ liệu tải (người dùng, lệnh) để đo hiệu năng theo mục 8.4';

    public function handle(OrderService $orders, WalletService $wallets, ReconciliationService $reconcile): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Lệnh tạo dữ liệu thử nghiệm; thêm --force nếu thật sự muốn chạy ở production.');

            return self::FAILURE;
        }

        if (Stock::query()->count() < 20) {
            $this->call('db:seed', ['--class' => StockSeeder::class, '--force' => true]);
        }

        $target = max(1, (int) $this->option('users'));
        $existing = User::query()->where('role', Role::Trader->value)->count();
        $password = Hash::make(Str::random(32));
        for ($i = $existing; $i < $target; $i++) {
            $user = User::query()->create([
                'name' => 'Nhà đầu tư tải '.($i + 1),
                'email' => 'load-'.Str::lower(Str::random(10)).'@tradesim.test',
                'password' => $password,
                'role' => Role::Trader,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ]);
            $wallets->openWithInitialCapital($user);
        }

        $traders = User::query()->where('role', Role::Trader->value)->where('status', UserStatus::Active->value)->get();
        $stocks = Stock::query()->where('status', StockStatus::Active->value)->get();
        $n = max(0, (int) $this->option('orders'));

        $previousMode = MarketSetting::mode();
        MarketSetting::put('market_mode', MarketSetting::MODE_OPEN);
        $stats = ['filled' => 0, 'pending' => 0, 'rejected' => 0];
        $bar = $this->output->createProgressBar($n);

        try {
            for ($i = 0; $i < $n; $i++) {
                $user = $traders->random();
                $stock = $stocks->random();
                $holding = Holding::query()->where('user_id', $user->id)->where('stock_id', $stock->id)->first();
                $sellable = $holding ? intdiv($holding->availableQuantity(), 100) * 100 : 0;
                $limit = random_int(1, 100) <= 35;
                $price = $limit ? $this->limitPrice($stock, false) : $stock->last_price;
                // Lệnh mua vừa với tiền khả dụng (như người dùng thật); hết tiền thì bán bớt cổ phiếu đang có.
                $available = (int) Wallet::query()->where('user_id', $user->id)->value('balance') - (int) Wallet::query()->where('user_id', $user->id)->value('reserved');
                $affordable = intdiv((int) ($available / ($price * 1.0015)), 100) * 100;
                if ($affordable < 100 && $sellable < 100) {
                    // Hết tiền cho mã này: chọn bán một mã đang nắm giữ (nếu có).
                    $holding = Holding::query()->with('stock')->where('user_id', $user->id)
                        ->whereRaw('quantity - reserved_quantity >= 100')->inRandomOrder()->first();
                    if ($holding && $holding->stock->isTradable()) {
                        $stock = $holding->stock;
                        $sellable = intdiv($holding->availableQuantity(), 100) * 100;
                    }
                }
                $sell = $sellable >= 100 && ($affordable < 100 || random_int(1, 100) <= 40);
                $quantity = $sell
                    ? min($sellable, random_int(1, 5) * 100)
                    : max(100, min($affordable, random_int(1, 10) * 100));
                $price = $limit ? $this->limitPrice($stock, $sell) : null;

                $order = $orders->place($user, $stock, array_filter([
                    'side' => $sell ? 'sell' : 'buy',
                    'type' => $limit ? 'LO' : 'MP',
                    'quantity' => $quantity,
                    'limit_price' => $price,
                    'request_key' => 'load-'.Str::uuid(),
                ], fn ($v) => $v !== null))->order;

                $stats[match (true) {
                    $order->status->value === 'rejected' => 'rejected',
                    $order->isOpen() => 'pending',
                    default => 'filled',
                }]++;
                $bar->advance();
            }
        } finally {
            MarketSetting::put('market_mode', $previousMode);
        }
        $bar->finish();
        $this->newLine(2);

        $this->table(['Chỉ tiêu', 'Giá trị'], [
            ['Mã cổ phiếu', Stock::query()->count()],
            ['Nhà đầu tư', User::query()->where('role', Role::Trader->value)->count()],
            ['Tổng lệnh trong CSDL', Order::query()->count()],
            ['Lệnh vừa tạo: khớp / chờ / từ chối', "{$stats['filled']} / {$stats['pending']} / {$stats['rejected']}"],
        ]);

        $result = $reconcile->run('artisan:seed-load');
        $this->line($result['ok'] ? 'Đối soát khớp toàn bộ.' : 'Đối soát phát hiện '.count($result['issues']).' chênh lệch.');

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }

    /** Giá LO trong biên độ, theo bước giá, quanh giá hiện tại. */
    private function limitPrice(Stock $stock, bool $sell): int
    {
        $tick = Stock::tickSize($stock->last_price);
        $offset = random_int(-3, 3) * $tick + ($sell ? $tick : -$tick);
        $price = intdiv($stock->last_price + $offset, $tick) * $tick;

        return max($stock->floor_price, min($stock->ceiling_price, $price));
    }
}

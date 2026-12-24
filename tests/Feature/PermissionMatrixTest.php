<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Stock;
use App\Models\User;
use App\Services\WalletService;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Ma trận phân quyền (thiết kế mục 5.2, FR-02, BR-17, tiêu chí mục 11):
 * khách, nhà đầu tư, quản trị viên và tài khoản bị khóa trên mọi trang và thao tác chính.
 */
class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $trader;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
        Stock::factory()->create(['symbol' => 'HPG', 'reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);
        $this->trader = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($this->trader);
        $this->admin = User::factory()->admin()->create();
    }

    /** Trang chỉ dành cho nhà đầu tư. */
    public static function traderPages(): array
    {
        return array_map(fn ($u) => [$u], [
            '/portfolio', '/orders', '/trades', '/wallet', '/finance', '/finance/reports/2026-11',
            '/watchlist', '/alerts', '/allocation-limits', '/api-tokens', '/learn',
        ]);
    }

    /** Trang chỉ dành cho quản trị viên. */
    public static function adminPages(): array
    {
        return array_map(fn ($u) => [$u], [
            '/admin', '/admin/stocks', '/admin/stocks/create', '/admin/users', '/admin/users/create',
            '/admin/settings', '/admin/reconcile', '/admin/audit-logs', '/admin/lessons', '/admin/lessons/create',
        ]);
    }

    /** Trang cho mọi tài khoản đã đăng nhập. */
    public static function accountPages(): array
    {
        return array_map(fn ($u) => [$u], ['/dashboard', '/profile', '/notifications']);
    }

    #[DataProvider('traderPages')]
    public function test_trader_pages(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->trader)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admin_pages(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->trader)->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }

    #[DataProvider('accountPages')]
    public function test_account_pages(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->trader)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }

    public function test_public_pages_and_guest_only_pages(): void
    {
        foreach (['/market', '/market/HPG', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk();
        }
        // Đã đăng nhập thì không vào lại trang đăng nhập/đăng ký.
        $this->actingAs($this->trader)->get('/login')->assertRedirect();
        $this->actingAs($this->trader)->get('/register')->assertRedirect();
    }

    public function test_admin_actions_are_forbidden_to_traders(): void
    {
        $this->actingAs($this->trader)->post('/admin/prices/run')->assertForbidden();
        $this->actingAs($this->trader)->post('/admin/session/close')->assertForbidden();
        $this->actingAs($this->trader)->post('/admin/reconcile')->assertForbidden();
        $this->actingAs($this->trader)->put('/admin/settings', [])->assertForbidden();
        $this->actingAs($this->trader)->post("/admin/users/{$this->trader->id}/adjust", ['amount' => 1_000_000, 'reason' => 'Tự cộng tiền'])->assertForbidden();
        $this->actingAs($this->trader)->delete("/admin/users/{$this->admin->id}")->assertForbidden();
        $this->assertSame(100_000_000, $this->trader->wallet()->value('balance'));
    }

    public function test_admin_cannot_trade_or_export_reports(): void
    {
        $stock = Stock::query()->sole();
        $this->actingAs($this->admin)->post('/orders', [
            'stock_id' => $stock->id, 'side' => 'buy', 'type' => 'MP', 'quantity' => 100, 'request_key' => (string) Str::uuid(),
        ])->assertForbidden();
        $this->actingAs($this->admin)->get('/finance/reports/2026-11/csv')->assertForbidden();
        $this->assertSame(0, Order::query()->count());
    }

    public function test_admin_cannot_adjust_admin_wallet_or_delete_self(): void
    {
        $this->actingAs($this->admin)->post("/admin/users/{$this->admin->id}/adjust", ['amount' => 1_000, 'reason' => 'Thử điều chỉnh'])->assertForbidden();
        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")->assertSessionHas('error');
        $this->assertModelExists($this->admin);
    }

    public function test_traders_cannot_touch_each_others_resources(): void
    {
        $other = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($other);
        $stock = Stock::query()->sole();

        $this->actingAs($other)->post('/orders', [
            'stock_id' => $stock->id, 'side' => 'buy', 'type' => 'LO', 'quantity' => 100, 'limit_price' => 25_000, 'request_key' => (string) Str::uuid(),
        ]);
        $order = Order::query()->sole();
        $alert = $other->priceAlerts()->create(['stock_id' => $stock->id, 'condition' => 'gte', 'target_price' => 30_000, 'status' => 'active']);

        $this->actingAs($this->trader)->delete("/orders/{$order->id}")->assertForbidden();
        $this->actingAs($this->trader)->get("/alerts/{$alert->id}/edit")->assertForbidden();
        $this->actingAs($this->trader)->delete("/alerts/{$alert->id}")->assertForbidden();
        $this->assertTrue($order->fresh()->isOpen());
        $this->assertModelExists($alert);

        // Sổ lệnh chỉ hiện lệnh của chính mình.
        $this->actingAs($this->trader)->get('/orders')->assertViewHas('orders', fn ($p) => $p->total() === 0);
    }

    public function test_locked_account_is_logged_out_on_next_request(): void
    {
        $this->actingAs($this->trader)->get('/dashboard')->assertOk();

        $this->trader->update(['status' => UserStatus::Locked]);

        $this->actingAs($this->trader)->get('/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(AuditLog::query()->where('action', 'auth.forced_logout')->exists());
    }

    public function test_locked_account_cannot_log_in(): void
    {
        $locked = User::factory()->locked()->create(['password' => 'matkhau123']);

        $this->post('/login', ['email' => $locked->email, 'password' => 'matkhau123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/market')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}

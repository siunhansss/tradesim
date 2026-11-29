<?php

namespace Tests\Feature;

use App\Models\JobRun;
use App\Models\PortfolioSnapshot;
use App\Models\Stock;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\PortfolioSnapshotter;
use App\Services\ReconciliationService;
use App\Services\WalletService;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Admin xem tài chính có ghi audit (BR-17), điều chỉnh bằng bút toán ADJUST (quy trình 5.8), trang tổng quan Admin. */
class AdminFinanceViewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $trader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->trader = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($this->trader);
    }

    public function test_admin_dashboard_is_admin_only(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Tổng quan quản trị')->assertSee('failed_jobs');
        $this->actingAs($this->trader)->get('/admin')->assertForbidden();
    }

    public function test_admin_viewing_user_finance_is_audited(): void
    {
        $this->actingAs($this->admin)->get("/admin/users/{$this->trader->id}?reason=Hỗ trợ ticket 12")
            ->assertOk()->assertSee('100.000.000')->assertSee('BR-15: khớp');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.viewed_finance', 'user_id' => $this->admin->id, 'auditable_id' => $this->trader->id,
        ]);
        $this->actingAs($this->trader)->get("/admin/users/{$this->trader->id}")->assertForbidden();
    }

    public function test_adjustment_is_ledgered_audited_and_keeps_br15(): void
    {
        $this->actingAs($this->admin)->post("/admin/users/{$this->trader->id}/adjust", ['amount' => 5_000_000, 'reason' => 'Bù lỗi dữ liệu demo'])
            ->assertRedirect(route('admin.users.show', $this->trader))->assertSessionHas('success');

        $tx = WalletTransaction::query()->where('type', 'adjust')->sole();
        $this->assertSame(5_000_000, $tx->amount);
        $this->assertSame('Bù lỗi dữ liệu demo', $tx->note);
        $this->assertSame(105_000_000, $this->trader->wallet()->value('balance'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'wallet.adjust', 'result' => 'ok', 'user_id' => $this->admin->id]);
        $this->assertTrue(app(ReconciliationService::class)->run('test')['ok']);

        // Lý do bắt buộc; không cho làm số dư khả dụng âm (BR-02).
        $this->actingAs($this->admin)->post("/admin/users/{$this->trader->id}/adjust", ['amount' => 1000])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post("/admin/users/{$this->trader->id}/adjust", ['amount' => -200_000_000, 'reason' => 'Thử giảm quá số dư'])
            ->assertSessionHas('error');
        $this->assertSame(105_000_000, $this->trader->wallet()->value('balance'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'wallet.adjust', 'result' => 'denied']);
    }

    public function test_snapshot_stores_net_invested_and_run_date(): void
    {
        $stock = Stock::factory()->create(['reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);
        $this->actingAs($this->trader)->post('/orders', [
            'stock_id' => $stock->id, 'side' => 'buy', 'type' => 'MP', 'quantity' => 1000, 'request_key' => (string) Str::uuid(),
        ]);

        app(PortfolioSnapshotter::class)->take(now()->setDate(2026, 11, 27), 'test');
        app(PortfolioSnapshotter::class)->take(now()->setDate(2026, 11, 27), 'test');   // chạy lại không tạo trùng (BR-16)

        $snapshot = PortfolioSnapshot::query()->sole();
        $this->assertSame(100_000_000, $snapshot->net_invested);
        $this->assertSame($snapshot->total_assets - $snapshot->net_invested, $snapshot->realized_pnl + $snapshot->unrealized_pnl);
        $this->assertSame('2026-11-27', JobRun::query()->where('job', 'tradesim:snapshot')->latest('id')->first()->run_date->toDateString());
    }
}

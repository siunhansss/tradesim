<?php

namespace Tests\Feature;

use App\Models\MarketSession;
use App\Models\MarketSetting;
use App\Models\Order;
use App\Models\Stock;
use App\Models\User;
use App\Services\PriceEngine;
use App\Services\SessionCloser;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lịch sử phiên (thiết kế mục 4.2 market_sessions) và dữ liệu tải mục 8.4. */
class MarketSessionAndLoadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
    }

    public function test_price_ticks_open_and_close_records_one_session_per_day(): void
    {
        Stock::factory()->create(['reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);

        app(PriceEngine::class)->tick('test');
        app(PriceEngine::class)->tick('test');
        $session = MarketSession::query()->sole();
        $this->assertSame('open', $session->status);
        $this->assertSame(2, $session->price_ticks);
        $this->assertTrue($session->is_manual);   // môi trường test mở phiên thủ công

        app(SessionCloser::class)->close('test');
        app(SessionCloser::class)->close('test');   // chạy lại cùng ngày không tạo bản ghi mới

        $session = MarketSession::query()->sole();
        $this->assertSame('closed', $session->status);
        $this->assertNotNull($session->closed_at);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/settings')->assertOk()->assertSee('Lịch sử phiên')->assertSee('Đã chốt');
    }

    public function test_closed_market_tick_does_not_open_session(): void
    {
        MarketSetting::put('market_mode', 'closed');
        app(PriceEngine::class)->tick('test');

        $this->assertSame(0, MarketSession::query()->count());
    }

    public function test_seed_load_creates_users_and_orders_and_reconciles(): void
    {
        $this->artisan('tradesim:seed-load', ['--users' => 4, '--orders' => 60])
            ->assertSuccessful()
            ->expectsOutputToContain('Đối soát khớp toàn bộ');

        $this->assertSame(4, User::query()->where('role', 'trader')->count());
        $this->assertSame(60, Order::query()->count());
        $this->assertGreaterThanOrEqual(20, Stock::query()->count());
        // Trạng thái phiên được trả lại như trước khi chạy.
        $this->assertSame('open', MarketSetting::mode());
    }
}

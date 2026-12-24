<?php

namespace Tests\Feature;

use App\Models\JobRun;
use App\Models\MarketSetting;
use App\Models\Stock;
use App\Models\Trade;
use App\Models\User;
use App\Services\WalletService;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/** M10: cấu hình thị trường (FR-13, FR-14, BR-04, BR-13). */
class SettingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'market_mode' => 'open',
            'trading_sessions' => '09:00-11:30,13:00-14:45',
            'price_interval_seconds' => 30,
            'snapshot_time' => '15:05',
            'fee_percent' => '0,15',
            'tax_percent' => '0,1',
            'initial_capital' => 100_000_000,
            'max_fill_per_tick' => 1000,
            'volatility_percent' => '1,1',
        ], $overrides);
    }

    public function test_only_admin_can_access_settings(): void
    {
        $trader = User::factory()->create();

        $this->actingAs($trader)->get('/admin/settings')->assertForbidden();
        $this->actingAs($trader)->put('/admin/settings', $this->validData(['fee_percent' => '0,5']))->assertForbidden();
        $this->actingAs($trader)->post('/admin/prices/run')->assertForbidden();
        $this->assertSame('0.0015', MarketSetting::value('fee_rate'));
    }

    public function test_admin_sees_current_values(): void
    {
        $this->actingAs($this->admin)->get('/admin/settings')
            ->assertOk()->assertSee('Cấu hình thị trường')->assertSee('value="0,15"', false);
    }

    public function test_admin_updates_settings_and_changes_are_audited(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/settings', $this->validData(['market_mode' => 'closed', 'fee_percent' => '0,2', 'initial_capital' => 50_000_000]))
            ->assertRedirect(route('admin.settings.edit'))->assertSessionHas('success');

        $this->assertFalse(MarketSetting::isMarketOpen());
        $this->assertSame('0.002', MarketSetting::value('fee_rate'));
        $this->assertSame(50_000_000, MarketSetting::initialCapital());
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.update', 'user_id' => $this->admin->id]);
    }

    public function test_auto_mode_follows_trading_sessions(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->validData(['market_mode' => 'auto']))->assertSessionHasNoErrors();

        // Giờ Việt Nam (UTC+7): thứ Hai 10:00 và 13:30 mở; 12:00, 15:00 và thứ Bảy đóng (mục 6.2).
        $at = fn (string $local) => Carbon::parse($local, 'Asia/Ho_Chi_Minh');
        $this->assertTrue(MarketSetting::isMarketOpen($at('2026-11-30 10:00')));
        $this->assertTrue(MarketSetting::isMarketOpen($at('2026-11-30 13:30')));
        $this->assertFalse(MarketSetting::isMarketOpen($at('2026-11-30 12:00')));
        $this->assertFalse(MarketSetting::isMarketOpen($at('2026-11-30 14:45')));
        $this->assertFalse(MarketSetting::isMarketOpen($at('2026-11-28 10:00')));
    }

    public function test_scheduler_closes_only_at_latest_configured_end_on_weekdays(): void
    {
        $this->assertSame('14:45', MarketSetting::closeTime());
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'tradesim:close-session'));
        $this->assertNotNull($event);
        $this->actingAs($this->admin)->put('/admin/settings', $this->validData([
            'market_mode' => 'auto', 'trading_sessions' => '13:00-15:30,09:00-11:30',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('15:30', MarketSetting::closeTime());
        $due = function (string $time) use ($event): bool {
            $this->travelTo(Carbon::parse($time, 'Asia/Ho_Chi_Minh'));

            return $event->isDue($this->app) && $event->filtersPass($this->app);
        };

        $this->assertFalse($due('2026-11-30 11:30'));
        $this->assertFalse($due('2026-11-30 14:45'));
        $this->assertTrue($due('2026-11-30 15:30'));
        $this->assertFalse($due('2026-11-28 15:30'));
    }

    public function test_invalid_session_schedule_is_rejected(): void
    {
        $this->actingAs($this->admin)->from('/admin/settings')
            ->put('/admin/settings', $this->validData(['trading_sessions' => '11:30-09:00', 'price_interval_seconds' => 2, 'snapshot_time' => '25:00', 'market_mode' => 'x']))
            ->assertSessionHasErrors(['trading_sessions', 'price_interval_seconds', 'snapshot_time', 'market_mode']);
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->actingAs($this->admin)->from('/admin/settings')
            ->put('/admin/settings', $this->validData([
                'fee_percent' => '5', 'tax_percent' => 'abc', 'initial_capital' => '', 'max_fill_per_tick' => 150, 'volatility_percent' => '10',
            ]))
            ->assertSessionHasErrors(['fee_percent', 'tax_percent', 'initial_capital', 'max_fill_per_tick', 'volatility_percent']);

        $this->assertSame('0.0015', MarketSetting::value('fee_rate'));
    }

    public function test_fee_change_does_not_alter_existing_trades(): void
    {
        $stock = Stock::factory()->create(['reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);
        $trader = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($trader);
        $buy = fn () => $this->actingAs($trader)->post('/orders', [
            'stock_id' => $stock->id, 'side' => 'buy', 'type' => 'MP', 'quantity' => 1000, 'request_key' => (string) Str::uuid(),
        ])->assertSessionHas('success');

        $buy();
        $this->actingAs($this->admin)->put('/admin/settings', $this->validData(['fee_percent' => '0,2']));
        $buy();

        [$old, $new] = Trade::query()->orderBy('id')->get()->all();
        $this->assertSame(39_000, $old->fee);           // 0,15% của 26 triệu, giữ nguyên
        $this->assertSame('0.001500', $old->fee_rate);
        $this->assertSame(52_000, $new->fee);           // 0,2% của 26 triệu
        $this->assertSame('0.002000', $new->fee_rate);
    }

    public function test_admin_can_run_price_engine(): void
    {
        Stock::factory(3)->create();

        $this->actingAs($this->admin)->from('/admin/settings')->post('/admin/prices/run')
            ->assertRedirect('/admin/settings')->assertSessionHas('success');
        $this->assertSame('ok', JobRun::query()->sole()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'prices.run']);
    }
}

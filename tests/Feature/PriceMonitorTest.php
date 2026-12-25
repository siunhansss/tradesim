<?php

namespace Tests\Feature;

use App\Models\JobRun;
use App\Models\MarketSetting;
use App\Models\Stock;
use App\Models\User;
use App\Services\LimitOrderMatcher;
use App\Services\PriceEngine;
use App\Services\PriceMonitor;
use App\Services\PriceSchedule;
use App\Support\Format;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PriceMonitorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        // Dùng khóa CSDL như bản cài mặc định, kiểm tra cả thời hạn trong cache_locks.
        Cache::setDefaultDriver('database');
        $this->seed(MarketSettingSeeder::class);
        MarketSetting::put('market_mode', 'open');
        MarketSetting::put('price_interval_seconds', '5');
        $this->admin = User::factory()->admin()->create();
        Stock::factory()->create();
    }

    private function state(): string
    {
        return app(PriceMonitor::class)->snapshot()['state'];
    }

    public function test_scheduler_detects_an_abandoned_mutex_and_recovers_without_clearing_other_locks(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'tradesim:prices'));
        $this->assertStringContainsString('--scheduled', $event->command);
        $this->assertSame(5, $event->repeatSeconds);
        $this->assertSame(1, $event->expiresAt);
        $this->assertSame(PriceSchedule::MUTEX, $event->mutexName());
        $other = Cache::lock('another-task', 120);
        $this->assertTrue($other->get());
        $this->assertTrue($event->mutex->create($event));
        $this->assertFalse($event->filtersPass($this->app));
        $this->assertSame('running', $this->state());

        for ($i = 1; $i <= 11; $i++) {
            $this->travel(5)->seconds();
            $this->assertFalse($event->filtersPass($this->app));
        }
        $this->assertSame('locked', $this->state());
        $response = $this->actingAs($this->admin)->getJson('/admin/settings/monitor')->assertOk()
            ->assertJsonPath('state', 'locked');
        $this->assertStringContainsString('Có thể kẹt khóa', $response->json('panel'));
        $this->assertTrue($event->mutex->exists($event));
        $this->assertDatabaseCount('job_runs', 0);
        $this->assertDatabaseCount('stock_prices', 0);

        $this->travel(6)->seconds();
        $this->assertTrue($event->filtersPass($this->app));
        $this->artisan('tradesim:prices', ['--scheduled' => true])->assertSuccessful();
        $this->assertSame('healthy', $this->state());
        $this->assertSame('scheduler', JobRun::query()->sole()->details['actor']);
        $this->assertFalse($event->filtersPass($this->app));
        $this->assertFalse(Cache::lock('another-task', 120)->get());
        $other->release();
    }

    public function test_engine_lock_serializes_admin_cli_and_scheduler_and_survives_late_release(): void
    {
        $old = PriceSchedule::engineLock();
        $this->assertTrue($old->get());
        $this->actingAs($this->admin)->post('/admin/prices/run')->assertSessionHas('warning');
        $this->artisan('tradesim:prices')->expectsOutputToContain('busy')->assertSuccessful();
        $this->assertSame('busy', app(PriceEngine::class)->tick('scheduler')['status']);
        $this->assertDatabaseCount('stock_prices', 0);

        $this->travel(61)->seconds();
        $new = PriceSchedule::engineLock();
        $this->assertTrue($new->get());
        $old->release();
        $this->assertFalse(PriceSchedule::engineLock()->get());
        $new->release();
        $this->actingAs($this->admin)->post('/admin/prices/run')->assertSessionHas('success');
        $this->assertDatabaseCount('stock_prices', 1);
        $this->assertFalse(PriceSchedule::engineLock()->isLocked());
    }

    public function test_long_match_renews_its_lease_and_does_not_remove_the_next_owners_lock(): void
    {
        $this->mock(LimitOrderMatcher::class)->shouldReceive('run')->once()->andReturnUsing(function ($keepAlive) {
            for ($i = 0; $i < 3; $i++) {
                $this->travel(25)->seconds();
                $keepAlive();
            }
            $this->assertFalse(PriceSchedule::engineLock()->get());

            // Lượt cũ bị treo rồi tiếp tục sau khi một tiến trình khác đã nhận khóa.
            $this->travel(61)->seconds();
            $this->assertTrue(PriceSchedule::engineLock()->get());
            $keepAlive();
            $this->fail('Phải dừng khi mất khóa.');
        });
        $this->assertSame('failed', app(PriceEngine::class)->tick('artisan')['status']);
        $this->assertStringContainsString('mất khóa', JobRun::query()->sole()->error);
        $this->assertTrue(PriceSchedule::engineLock()->isLocked());
    }

    public function test_manual_success_does_not_mask_stopped_scheduler_or_overwrite_last_automatic_success(): void
    {
        $this->assertTrue(PriceSchedule::shouldRun());
        $this->artisan('tradesim:prices', ['--scheduled' => true])->assertSuccessful();
        $at = Format::datetime(now());
        $this->travel(30)->seconds();
        $this->artisan('tradesim:prices')->assertSuccessful();
        $this->assertSame('offline', $this->state());
        $monitor = app(PriceMonitor::class)->snapshot();
        $this->assertSame('artisan', $monitor['last']->details['actor']);
        $this->assertSame($at, Format::datetime($monitor['automatic']->finished_at));
        $this->assertSame(Format::datetime(now()), Format::datetime($monitor['last']->finished_at));

        MarketSetting::put('market_mode', 'closed');
        $this->assertFalse(PriceSchedule::shouldRun());
        $this->travel(120)->seconds();
        $this->assertSame('closed', $this->state());
        MarketSetting::put('market_mode', 'open');
        $this->assertTrue(PriceSchedule::shouldRun());
        $this->assertSame('waiting', $this->state());
    }

    public function test_long_period_is_not_a_stall_but_a_missed_due_time_is_detected(): void
    {
        MarketSetting::put('price_interval_seconds', '300');
        $this->assertTrue(PriceSchedule::shouldRun());
        $this->artisan('tradesim:prices', ['--scheduled' => true])->assertSuccessful();
        $this->travel(290)->seconds();
        $this->assertFalse(PriceSchedule::shouldRun());
        $this->assertSame('healthy', $this->state());
        $this->travel(10)->seconds();
        $this->assertTrue(PriceSchedule::shouldRun());
        $this->travel(20)->seconds();
        $this->assertTrue(PriceSchedule::shouldRun());
        $this->assertSame('delayed', $this->state());
    }

    public function test_monitor_is_private_read_only_and_retains_success_after_a_failure(): void
    {
        $url = '/admin/settings/monitor';
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/settings')->assertOk()
            ->assertSee('Giám sát cập nhật giá')->assertSee('price-monitor.js');
        $this->assertNull(PriceSchedule::lastCheck());
        $this->assertTrue(PriceSchedule::shouldRun());
        $this->artisan('tradesim:prices', ['--scheduled' => true])->assertSuccessful();
        $at = Format::datetime(now());
        $this->travel(5)->seconds();
        JobRun::query()->create([
            'job' => 'tradesim:prices', 'status' => 'failed', 'error' => '<b>Thử lỗi</b>',
            'started_at' => now(), 'finished_at' => now(),
        ]);

        $response = $this->getJson($url)->assertOk()->assertJsonPath('state', 'failed')
            ->assertJsonPath('period', 5);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertStringContainsString($at, $response->json('panel'));
        $this->assertStringContainsString('Tự động', $response->json('history'));
        $this->assertStringContainsString('&lt;b&gt;Thử lỗi&lt;/b&gt;', $response->json('history'));
        $this->assertDatabaseCount('stock_prices', 1);
        $this->assertDatabaseCount('job_runs', 2);
    }
}

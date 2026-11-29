<?php

namespace Tests\Feature;

use App\Models\MarketSetting;
use App\Models\Stock;
use App\Models\User;
use App\Services\PortfolioService;
use App\Services\PriceEngine;
use App\Services\WalletService;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Bảng giá tự cập nhật (FR-25), cảnh báo giá cũ (quy trình 5.2, 5.9a, BR-12, BR-18), chu kỳ cập nhật giá (mục 6.2). */
class MarketLiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
    }

    public function test_live_endpoint_returns_prices_with_source_and_time(): void
    {
        Stock::factory()->create(['symbol' => 'HPG', 'reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_500, 'last_price_at' => now()]);
        Stock::factory()->create(['symbol' => 'FPT', 'reference_price' => 100_000, ...Stock::priceBand(100_000), 'last_price' => 99_000, 'last_price_at' => now()->subHour()]);

        $this->getJson('/market/live?symbols=HPG,FPT')
            ->assertOk()
            ->assertJsonPath('open', true)
            ->assertJsonCount(2, 'stocks')
            ->assertJsonFragment(['symbol' => 'HPG', 'last_price' => 26_500, 'price_class' => 'px-up', 'stale' => false])
            ->assertJsonFragment(['symbol' => 'FPT', 'stale' => true]);

        $this->get('/market')->assertOk()->assertSee('data-live="HPG"', false)->assertSee('market\/live', false);
    }

    public function test_quick_search_symbols_and_favicon(): void
    {
        Stock::factory()->create(['symbol' => 'HPG', 'name' => 'CTCP Tập đoàn Hòa Phát', 'reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);
        Stock::factory()->create(['symbol' => 'ZZZ', 'status' => 'hidden', 'reference_price' => 10_000, ...Stock::priceBand(10_000), 'last_price' => 10_000]);

        $this->getJson('/market/symbols')->assertOk()
            ->assertJsonFragment(['symbol' => 'HPG', 'name' => 'CTCP Tập đoàn Hòa Phát'])
            ->assertJsonMissing(['symbol' => 'ZZZ']);

        $this->get('/market')->assertOk()
            ->assertSee('favicon.svg', false)->assertSee('site.webmanifest', false)->assertSee('images/logo.svg', false);
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }

    public function test_stale_price_warning_on_detail_portfolio_and_finance(): void
    {
        $stock = Stock::factory()->create(['symbol' => 'HPG', 'reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000, 'last_price_at' => now()]);
        $trader = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($trader);
        $this->actingAs($trader)->post('/orders', [
            'stock_id' => $stock->id, 'side' => 'buy', 'type' => 'MP', 'quantity' => 100, 'request_key' => (string) Str::uuid(),
        ]);

        $this->actingAs($trader)->get('/market/HPG')->assertDontSee('đã cũ');
        $stock->update(['last_price_at' => now()->subMinutes(30)]);

        $this->actingAs($trader)->get('/market/HPG')->assertSee('đã cũ');
        $this->actingAs($trader)->get('/portfolio')->assertSee('Giá cũ');
        $this->actingAs($trader)->get('/finance')->assertSee('Giá cũ')->assertSee('Phân bổ tài sản')->assertSee('Giá trị thanh lý ước tính');
        $this->assertTrue(app(PortfolioService::class)->summary($trader)['rows'][0]['stale']);

        // Ngoài phiên, giá đóng cửa là giá định giá hợp lệ, không coi là cũ (mục 6.2).
        MarketSetting::put('market_mode', 'closed');
        $this->assertFalse($stock->fresh()->isStale());
    }

    public function test_price_engine_respects_configured_interval(): void
    {
        MarketSetting::put('price_interval_seconds', '30');
        Cache::forget(PriceEngine::LAST_TICK_KEY);
        $this->assertTrue(PriceEngine::isDue());

        Stock::factory()->create(['reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);
        app(PriceEngine::class)->tick('test');
        $this->assertFalse(PriceEngine::isDue());

        $this->travel(31)->seconds();
        $this->assertTrue(PriceEngine::isDue());

        // Chu kỳ tối thiểu 5 giây khi demo.
        MarketSetting::put('price_interval_seconds', '1');
        $this->assertSame(5, MarketSetting::priceIntervalSeconds());
    }
}

<?php

namespace Tests\Feature;

use App\Models\AllocationLimit;
use App\Models\Order;
use App\Models\Stock;
use App\Models\User;
use App\Services\AllocationGuard;
use App\Services\WalletService;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Giới hạn tỷ trọng theo mã (quy trình 5.9e, FR-21, UC20). */
class AllocationLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $trader;

    private Stock $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
        $this->stock = Stock::factory()->create(['symbol' => 'HPG', 'reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_000]);
        $this->trader = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($this->trader);
    }

    private function buy(int $quantity, array $extra = []): TestResponse
    {
        return $this->actingAs($this->trader)->post('/orders', [
            'stock_id' => $this->stock->id, 'side' => 'buy', 'type' => 'MP', 'quantity' => $quantity,
            'request_key' => $extra['request_key'] ?? (string) Str::uuid(), ...$extra,
        ]);
    }

    public function test_trader_sets_and_deletes_limits(): void
    {
        $this->actingAs($this->trader)->put('/allocation-limits', ['stock_id' => $this->stock->id, 'max_weight' => '40'])
            ->assertRedirect(route('limits.index'))->assertSessionHas('success');
        $this->actingAs($this->trader)->put('/allocation-limits', ['stock_id' => $this->stock->id, 'max_weight' => '35,5']);
        $this->actingAs($this->trader)->put('/allocation-limits', ['max_weight' => '50']);

        $this->assertSame(2, AllocationLimit::query()->count());
        $this->assertSame('35.50', AllocationLimit::query()->where('stock_id', $this->stock->id)->value('max_weight'));
        $this->actingAs($this->trader)->get('/allocation-limits')->assertOk()->assertSee('HPG')->assertSee('ngưỡng chung');

        $this->actingAs($this->trader)->put('/allocation-limits', ['max_weight' => '150'])->assertSessionHasErrors('max_weight');

        $other = User::factory()->create();
        $limit = AllocationLimit::query()->first();
        $this->actingAs($other)->delete("/allocation-limits/{$limit->id}")->assertForbidden();
        $this->actingAs($this->trader)->delete("/allocation-limits/{$limit->id}")->assertSessionHas('success');
        $this->assertSame(1, AllocationLimit::query()->count());
    }

    public function test_specific_limit_overrides_general_limit(): void
    {
        AllocationLimit::query()->create(['user_id' => $this->trader->id, 'stock_id' => null, 'max_weight' => 10]);
        AllocationLimit::query()->create(['user_id' => $this->trader->id, 'stock_id' => $this->stock->id, 'max_weight' => 60]);

        $this->assertSame(60.0, app(AllocationGuard::class)->limitFor($this->trader, $this->stock));
    }

    public function test_buy_over_limit_requires_confirmation_and_saves_choice(): void
    {
        AllocationLimit::query()->create(['user_id' => $this->trader->id, 'stock_id' => $this->stock->id, 'max_weight' => 40]);
        $key = (string) Str::uuid();

        // 2.000 cp × 26.000 = 52 triệu ≈ 52% tổng tài sản > 40%: chưa tạo lệnh, yêu cầu xác nhận.
        $this->buy(2000, ['request_key' => $key])
            ->assertRedirect(route('market.show', 'HPG'))
            ->assertSessionHas('allocation_warning', function ($w) {
                return (float) $w['limit'] === 40.0 && $w['weight'] > 51 && $w['weight'] < 53;
            });
        $this->assertSame(0, Order::query()->count());

        $this->actingAs($this->trader)->withSession(['allocation_warning' => ['limit' => 40.0, 'weight' => 52.0], '_old_input' => ['request_key' => $key]])
            ->get('/market/HPG')->assertSee('Vượt ngưỡng tỷ trọng')->assertSee($key);

        // Xác nhận với cùng request_key: lệnh được tạo và lưu lựa chọn xác nhận.
        $this->buy(2000, ['request_key' => $key, 'confirm_over_limit' => '1'])->assertSessionHas('success');
        $order = Order::query()->sole();
        $this->assertTrue($order->over_limit_confirmed);
        $this->assertSame(2000, $order->filled_quantity);
    }

    public function test_buy_within_limit_or_sell_is_not_blocked(): void
    {
        AllocationLimit::query()->create(['user_id' => $this->trader->id, 'stock_id' => null, 'max_weight' => 40]);

        $this->buy(1000)->assertSessionHas('success');   // ≈ 26%
        $this->assertFalse(Order::query()->sole()->over_limit_confirmed);

        $this->actingAs($this->trader)->post('/orders', [
            'stock_id' => $this->stock->id, 'side' => 'sell', 'type' => 'MP', 'quantity' => 500, 'request_key' => (string) Str::uuid(),
        ])->assertSessionHas('success');
    }
}

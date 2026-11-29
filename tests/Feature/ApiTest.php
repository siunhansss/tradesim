<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\Stock;
use App\Models\User;
use App\Services\WalletService;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/** REST API chỉ đọc, xác thực token Sanctum (FR-26, UC21, thiết kế mục 6.5). */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private User $trader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
        Stock::factory()->create(['symbol' => 'HPG', 'reference_price' => 26_000, ...Stock::priceBand(26_000), 'last_price' => 26_500, 'last_price_at' => now()]);
        Stock::factory()->create(['symbol' => 'FPT', 'reference_price' => 100_000, ...Stock::priceBand(100_000), 'last_price' => 99_000, 'last_price_at' => now()]);
        $this->trader = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($this->trader);
    }

    public function test_trader_creates_token_shown_once_and_can_revoke(): void
    {
        $this->actingAs($this->trader)->post('/api-tokens', ['name' => 'Bảng tính', 'abilities' => ['prices:read']])
            ->assertRedirect(route('tokens.index'))->assertSessionHas('plain_token');

        $token = PersonalAccessToken::query()->sole();
        $this->actingAs($this->trader)->get('/api-tokens')->assertOk()->assertSee('Bảng tính')->assertSee('prices:read');
        $this->assertSame(['prices:read'], $token->abilities);
        $this->assertDatabaseHas('audit_logs', ['action' => 'api_token.create']);
        // Giá trị token không bao giờ nằm trong nhật ký (mục 8.2).
        $this->assertDatabaseMissing('audit_logs', ['details' => json_encode(['token' => $token->token])]);

        $this->actingAs(User::factory()->create())->delete("/api-tokens/{$token->id}")->assertNotFound();
        $this->actingAs($this->trader)->delete("/api-tokens/{$token->id}")->assertSessionHas('success');
        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_prices_endpoint_requires_token_with_ability(): void
    {
        $this->getJson('/api/v1/prices')->assertUnauthorized();
        $this->get('/api/v1/prices')->assertUnauthorized()->assertJsonStructure(['message']);

        $noAbility = $this->trader->createToken('x', ['portfolio:read'])->plainTextToken;
        $this->withToken($noAbility)->getJson('/api/v1/prices')->assertForbidden();
        // Trong cùng một test, guard Sanctum nhớ người dùng của request trước; xóa để đọc token mới.
        $this->app['auth']->forgetGuards();

        $token = $this->trader->createToken('x', ['prices:read'])->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/prices?symbols=hpg')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.symbol', 'HPG')
            ->assertJsonPath('data.0.last_price', 26_500)
            ->assertJsonPath('data.0.change', 500)
            ->assertJsonPath('data.0.stale', false)
            ->assertJsonStructure(['market' => ['open', 'status'], 'data' => [['price_source', 'price_at']], 'disclaimer']);
    }

    public function test_portfolio_returns_only_token_owner_data(): void
    {
        $this->actingAs($this->trader)->post('/orders', [
            'stock_id' => Stock::query()->where('symbol', 'HPG')->value('id'), 'side' => 'buy', 'type' => 'MP',
            'quantity' => 1000, 'request_key' => (string) Str::uuid(),
        ])->assertSessionHas('success');
        $other = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($other);

        $token = $this->trader->createToken('x', ['portfolio:read'])->plainTextToken;
        $res = $this->withToken($token)->getJson('/api/v1/portfolio')->assertOk();

        $data = $res->json('data');
        $this->assertSame('HPG', $data['holdings'][0]['symbol']);
        $this->assertSame(1000, $data['holdings'][0]['quantity']);
        // BR-15 qua API.
        $this->assertSame($data['total_assets'] - $data['net_invested'], $data['realized_pnl'] + $data['unrealized_pnl']);

        $otherToken = $other->createToken('y', ['portfolio:read'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/v1/portfolio')->assertOk()->assertJsonCount(0, 'data.holdings');
    }

    public function test_locked_account_token_is_forbidden(): void
    {
        $token = $this->trader->createToken('x', ['prices:read'])->plainTextToken;
        $this->trader->update(['status' => UserStatus::Locked]);

        $this->withToken($token)->getJson('/api/v1/prices')->assertForbidden();
    }

    public function test_openapi_document_is_published(): void
    {
        $this->get('/api/v1/openapi.yaml')->assertOk()->assertSee('openapi: 3.0.3', false)->assertSee('/portfolio', false);
    }
}

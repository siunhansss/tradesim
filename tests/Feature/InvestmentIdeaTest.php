<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Models\StockPrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvestmentIdeaTest extends TestCase
{
    use RefreshDatabase;

    public function test_investment_ideas_lists_recently_rising_stocks(): void
    {
        $rising = Stock::factory()->create([
            'symbol' => 'FPT',
            'name' => 'CTCP FPT',
            'reference_price' => 100_000,
            'ceiling_price' => 107_000,
            'floor_price' => 93_000,
            'last_price' => 103_000,
        ]);
        StockPrice::query()->create(['stock_id' => $rising->id, 'price' => 98_000, 'volume' => 100, 'source' => 'Seed', 'recorded_at' => now()->subMinutes(10)]);
        StockPrice::query()->create(['stock_id' => $rising->id, 'price' => 100_000, 'volume' => 100, 'source' => 'Seed', 'recorded_at' => now()->subMinutes(5)]);
        StockPrice::query()->create(['stock_id' => $rising->id, 'price' => 103_000, 'volume' => 100, 'source' => 'Seed', 'recorded_at' => now()]);

        Stock::factory()->create([
            'symbol' => 'VNM',
            'name' => 'CTCP Sữa Việt Nam',
            'reference_price' => 70_000,
            'ceiling_price' => 74_900,
            'floor_price' => 65_100,
            'last_price' => 68_000,
        ]);

        $this->get('/investment-ideas')
            ->assertOk()
            ->assertSee('Ý tưởng đầu tư')
            ->assertSee('FPT')
            ->assertDontSee('VNM');

        $this->get('/investment-ideas?window=7')->assertOk()->assertSee('FPT')->assertDontSee('VNM');
        $this->get('/investment-ideas?window=session')->assertOk()->assertSee('FPT')->assertDontSee('VNM');
    }
}

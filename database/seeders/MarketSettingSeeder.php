<?php

namespace Database\Seeders;

use App\Models\MarketSetting;
use Illuminate\Database\Seeder;

class MarketSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (MarketSetting::DEFAULTS as $key => [$value, $description]) {
            // Trạng thái phiên ban đầu theo môi trường: auto (theo lịch mục 6.2) hoặc open khi demo/kiểm thử.
            if ($key === 'market_mode') {
                $value = (string) config('tradesim.default_market_mode', $value);
            }
            MarketSetting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'description' => $description]);
        }
    }
}

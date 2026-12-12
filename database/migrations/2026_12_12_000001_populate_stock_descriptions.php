<?php

use Database\Seeders\StockSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (StockSeeder::DESCRIPTIONS as $symbol => $description) {
            DB::table('stocks')
                ->where('symbol', $symbol)
                ->where(fn ($q) => $q->whereNull('description')->orWhere('description', ''))
                ->update(['description' => $description]);
        }
    }

    public function down(): void
    {
        // Không xóa mô tả doanh nghiệp khi rollback để giữ dữ liệu đã cập nhật.
    }
};

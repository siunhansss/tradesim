<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - portfolio_snapshots.net_invested: vốn đầu tư ròng tại ngày chụp (thiết kế mục 4.2).
 * - job_runs.run_date: ngày nghiệp vụ được xử lý, để chạy lại đúng ngày bị lỗi (quy trình 5.9c).
 * - Chuyển cấu hình market_open (bật/tắt) sang market_mode (auto/open/closed) theo lịch phiên mục 6.2,
 *   giữ nguyên trạng thái hiện tại của hệ thống đang chạy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolio_snapshots', function (Blueprint $table) {
            $table->decimal('net_invested', 18, 0)->default(0)->after('total_assets');
        });

        Schema::table('job_runs', function (Blueprint $table) {
            $table->date('run_date')->nullable()->after('status');
        });

        $old = DB::table('market_settings')->where('key', 'market_open')->value('value');
        if ($old !== null) {
            DB::table('market_settings')->updateOrInsert(
                ['key' => 'market_mode'],
                ['value' => $old === '1' ? 'open' : 'closed', 'description' => 'Trạng thái phiên: auto (theo lịch), open (mở thủ công), closed (đóng)', 'updated_at' => now(), 'created_at' => now()],
            );
            DB::table('market_settings')->where('key', 'market_open')->delete();
        }

        // Cấu hình được cache vĩnh viễn (MarketSetting::allValues); sửa bảng trực tiếp phải xóa cache.
        Cache::forget('market_settings');
    }

    public function down(): void
    {
        $mode = DB::table('market_settings')->where('key', 'market_mode')->value('value');
        if ($mode !== null) {
            DB::table('market_settings')->updateOrInsert(['key' => 'market_open'], ['value' => $mode === 'closed' ? '0' : '1']);
            DB::table('market_settings')->where('key', 'market_mode')->delete();
        }
        Cache::forget('market_settings');

        Schema::table('job_runs', fn (Blueprint $table) => $table->dropColumn('run_date'));
        Schema::table('portfolio_snapshots', fn (Blueprint $table) => $table->dropColumn('net_invested'));
    }
};

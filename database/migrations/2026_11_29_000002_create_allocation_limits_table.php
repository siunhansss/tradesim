<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Giới hạn tỷ trọng theo mã (quy trình 5.9e, FR-21, UC20).
 * Lựa chọn xác nhận vượt ngưỡng được lưu cùng lệnh (orders.over_limit_confirmed).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocation_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // NULL: ngưỡng chung cho mọi mã. Mỗi người tối đa một ngưỡng chung (kiểm tra ở tầng ứng dụng).
            $table->foreignId('stock_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('max_weight', 5, 2);
            $table->timestamps();
            $table->unique(['user_id', 'stock_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('over_limit_confirmed')->default(false)->after('request_key');
            // Sổ lệnh lọc theo người dùng và thời gian (mục 8.3).
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropColumn('over_limit_confirmed');
        });
        Schema::dropIfExists('allocation_limits');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lịch sử phiên mô phỏng theo ngày giao dịch (thiết kế mục 4.2 market_sessions).
 * Cấu hình đóng/mở phiên vẫn nằm ở market_settings; bảng này ghi lại phiên đã diễn ra để tra cứu và báo cáo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_sessions', function (Blueprint $table) {
            $table->id();
            $table->date('trading_date')->unique();
            $table->string('status', 20)->default('scheduled');   // scheduled | open | closed
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->boolean('is_manual')->default(false);          // Admin mở thủ công khi demo
            $table->unsignedInteger('price_ticks')->default(0);    // số lần Price Engine cập nhật giá trong phiên
            $table->unsignedInteger('cancelled_orders')->default(0); // số lệnh LO hủy lúc chốt phiên
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_sessions');
    }
};

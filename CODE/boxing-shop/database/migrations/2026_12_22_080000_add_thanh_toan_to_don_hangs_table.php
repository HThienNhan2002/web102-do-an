<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            // Đơn cũ giữ số tiền ban đầu, không tự gán phương thức thanh toán.
            $table->unsignedBigInteger('phi_giao_hang')->default(0);
            $table->string('phuong_thuc_thanh_toan', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropColumn(['phi_giao_hang', 'phuong_thuc_thanh_toan']);
        });
    }
};

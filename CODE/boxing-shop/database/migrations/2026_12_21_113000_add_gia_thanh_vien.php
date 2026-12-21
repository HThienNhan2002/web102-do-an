<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gia_thanh_vien', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedTinyInteger('phan_tram');
        });

        DB::table('gia_thanh_vien')->insert(['id' => 1, 'phan_tram' => 5]);

        // Đơn cũ giữ nguyên đơn giá và tổng tiền, không áp dụng giảm giá hồi tố.
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->unsignedTinyInteger('phan_tram_thanh_vien')->default(0);
            $table->unsignedBigInteger('giam_thanh_vien')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropColumn(['phan_tram_thanh_vien', 'giam_thanh_vien']);
        });

        Schema::dropIfExists('gia_thanh_vien');
    }
};

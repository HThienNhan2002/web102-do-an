<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ma_giam_gias', function (Blueprint $table) {
            $table->id();
            $table->string('ma', 20)->unique();
            $table->unsignedBigInteger('so_tien');
            $table->unsignedBigInteger('toi_thieu');
            $table->boolean('hoat_dong')->default(false);
        });

        DB::table('ma_giam_gias')->insert([
            'ma' => 'BOX50', 'so_tien' => 50000, 'toi_thieu' => 500000, 'hoat_dong' => true,
        ]);

        // Lưu giá trị lúc mua để việc đổi tên hoặc tắt mã không ảnh hưởng đến đơn đã đặt.
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->string('ma_giam_gia', 20)->nullable();
            $table->unsignedBigInteger('giam_theo_ma')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropColumn(['ma_giam_gia', 'giam_theo_ma']);
        });
        Schema::dropIfExists('ma_giam_gias');
    }
};

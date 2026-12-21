<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Lưu dưới dạng chuỗi để giữ số 0 đầu tiên. Tài khoản cũ có thể bổ sung sau.
            $table->string('dien_thoai', 10)->nullable();
            $table->string('dia_chi', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['dien_thoai', 'dia_chi']);
        });
    }
};

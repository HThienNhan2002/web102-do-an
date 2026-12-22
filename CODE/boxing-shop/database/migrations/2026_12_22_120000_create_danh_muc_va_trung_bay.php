<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danh_mucs', function (Blueprint $table) {
            $table->id();
            $table->string('ten', 60);
            $table->string('ten_chuan', 120)->unique();
        });

        // Mỗi sản phẩm có tối đa một dòng trưng bày. Không sửa cấu trúc bảng sản phẩm cũ.
        Schema::create('trung_bay_san_phams', function (Blueprint $table) {
            $table->unsignedBigInteger('san_pham_id')->primary();
            $table->foreign('san_pham_id')->references('id')->on('san_phams')->cascadeOnDelete();
            $table->foreignId('danh_muc_id')->nullable()->constrained('danh_mucs')->restrictOnDelete();
            $table->index('danh_muc_id');
            $table->text('mo_ta')->nullable();
            $table->boolean('dang_ban')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trung_bay_san_phams');
        Schema::dropIfExists('danh_mucs');
    }
};

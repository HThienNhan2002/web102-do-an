<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->timestamp('hoan_thanh_luc')->nullable();
            $table->index(['trang_thai', 'hoan_thanh_luc'], 'don_hangs_thong_ke_idx');
        });

        // Đơn đã hoàn thành ở Bước 9 chỉ có thời điểm cập nhật cuối.
        // Dùng Query Builder để giữ nguyên updated_at, giá trị và trạng thái đơn.
        DB::table('don_hangs')
            ->where('trang_thai', 'hoan_thanh')
            ->whereNull('hoan_thanh_luc')
            ->whereNotNull('updated_at')
            ->update(['hoan_thanh_luc' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropIndex('don_hangs_thong_ke_idx');
        });

        Schema::table('don_hangs', function (Blueprint $table) {
            $table->dropColumn('hoan_thanh_luc');
        });
    }
};

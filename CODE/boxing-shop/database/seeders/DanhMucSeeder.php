<?php

namespace Database\Seeders;

use App\Support\TrungBay;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DanhMucSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Dữ liệu minh họa cho cửa hàng đang có các mẫu 10, 12, 14 và 16 oz.
            foreach ([[10, 12], [14, 16]] as [$tu, $den]) {
                // Không ghi đè danh mục, mô tả hay trạng thái quản trị viên đã chọn.
                $cacId = DB::table('san_phams')->whereBetween('oz', [$tu, $den])
                    ->whereNotIn('id', DB::table('trung_bay_san_phams')->select('san_pham_id'))
                    ->pluck('id');
                if ($cacId->isEmpty()) {
                    continue;
                }

                $ten = "Găng {$tu}–{$den} oz";
                $khoa = TrungBay::chuanTen($ten);
                $id = DB::table('danh_mucs')->where('ten_chuan', $khoa)->value('id');
                if ($id === null) {
                    $id = DB::table('danh_mucs')->insertGetId(['ten' => $ten, 'ten_chuan' => $khoa]);
                }

                foreach ($cacId as $sanPhamId) {
                    DB::table('trung_bay_san_phams')->insert([
                        'san_pham_id' => $sanPhamId, 'danh_muc_id' => $id,
                    ]);
                }
            }
        });
    }
}

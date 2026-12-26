<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DuLieuMauSeeder extends Seeder
{
    // Chạy riêng sau migrate trên bản cài mới. Không đặt lại kho hay tài khoản đang dùng.
    public function run(): void
    {
        if (!app()->environment('local', 'testing') || DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Chỉ nạp dữ liệu mẫu trên SQLite cục bộ.');
        }

        $thuMuc = dirname(base_path(), 2).'/DATA/sample-data';
        $dia = Storage::disk('public');
        $daTao = [];
        $matKhau = [];

        try {
            DB::transaction(function () use ($thuMuc, $dia, &$daTao, &$matKhau) {
                foreach (['users', 'san_phams', 'danh_mucs', 'don_hangs'] as $bang) {
                    if (DB::table($bang)->exists()) {
                        $this->command?->warn('Đã có dữ liệu. Giữ nguyên cửa hàng và tài khoản.');
                        return;
                    }
                }

                // Migration tạo sẵn mức 5% và BOX50. Giữ các thiết lập đã được chỉnh.
                if ((int) DB::table('gia_thanh_vien')->where('id', 1)->value('phan_tram') !== 5
                    || DB::table('ma_giam_gias')->count() !== 1
                    || !DB::table('ma_giam_gias')->where([
                        'ma' => 'BOX50', 'toi_thieu' => 500000, 'so_tien' => 50000, 'hoat_dong' => true,
                    ])->exists()) {
                    throw new RuntimeException('Ưu đãi đã thay đổi. Hãy dùng bản cài mới để nạp mẫu.');
                }

                $mau = json_decode(file_get_contents($thuMuc.'/gang-tay.json'), true, 512, JSON_THROW_ON_ERROR);
                $co = array_column($mau, 'oz');
                sort($co);
                if (count($mau) !== 4 || $co !== [10, 12, 14, 16]) {
                    throw new RuntimeException('Cần đủ 4 mẫu găng 10, 12, 14 và 16 oz.');
                }

                foreach ($mau as $sp) {
                    $oz = $sp['oz'];
                    $tenAnh = $sp['anh'];
                    if (!preg_match('/\Agang-'.$oz.'\.(jpg|png|webp)\z/', $tenAnh)) {
                        throw new RuntimeException("Sai tên ảnh găng {$oz} oz.");
                    }
                    $nguon = $thuMuc.'/anh/'.$tenAnh;
                    $dich = 'san-pham/demo/'.$tenAnh;
                    if (!is_file($nguon) || !@getimagesize($nguon) || $dia->exists($dich)) {
                        throw new RuntimeException("Kiểm tra ảnh nguồn và ảnh đích của găng {$oz} oz.");
                    }
                    $anh = file_get_contents($nguon);
                    if ($anh === false || !$dia->put($dich, $anh)) {
                        throw new RuntimeException("Không lưu được ảnh {$tenAnh}.");
                    }
                    $daTao[] = $dich;
                    DB::table('san_phams')->insert([
                        'ten' => "Găng tay boxing {$oz} oz", 'mau' => $sp['mau'], 'oz' => $oz,
                        'gia' => $sp['gia'], 'tonkho' => $sp['tonkho'], 'hinh_anh' => $dich,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                $this->call(DanhMucSeeder::class);
                DB::table('gia_thanh_vien')->where('id', 1)->update(['phan_tram' => 10]);
                DB::table('ma_giam_gias')->insert([
                    'ma' => 'BOX49', 'so_tien' => 50000, 'toi_thieu' => 100000, 'hoat_dong' => true,
                ]);

                foreach (['khach@example.test' => false, 'quantri@example.test' => true] as $email => $admin) {
                    $matKhau[$email] = Str::random(16);
                    DB::table('users')->insert([
                        'name' => $admin ? 'Quản trị thử' : 'Thành viên thử',
                        'email' => $email, 'is_admin' => $admin,
                        'password' => Hash::make($matKhau[$email]),
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            });
        } catch (\Throwable $loi) {
            // SQLite hoàn tác dữ liệu. Chỉ dọn các ảnh vừa chép trong lần chạy này.
            if ($daTao) {
                $dia->delete($daTao);
            }
            throw $loi;
        }

        if (app()->environment('local') && $matKhau) {
            $this->command?->info('Đã tạo 4 mẫu và 2 danh mục. Lưu mật khẩu thử ở nơi riêng, không đưa lên Git.');
            foreach ($matKhau as $email => $giaTri) {
                $this->command?->line($email.'    '.$giaTri);
            }
        }
    }
}

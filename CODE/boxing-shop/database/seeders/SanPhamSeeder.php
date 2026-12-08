<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SanPham;
class SanPhamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SanPham::create(
            [
                'ten' => 'Găng tay boxing 12 oz',
                'oz' => 12,
                'mau' => 'Trắng',
                'gia' => 450000,
                'tonkho' => 8,
            ]);
            SanPham::create(
            [
                'ten' => 'Găng tay boxing 14 oz',
                'oz' => 14,
                'mau' => 'Đen',
                'gia' => 520000,
                'tonkho' => 0,
            ]);
            SanPham::create(
            [
                'ten' => 'Găng tay boxing 16 oz',
                'oz' => 16,
                'mau' => 'ĐỎ',
                'gia' => 600000,
                'tonkho' => 5,
            ]);
    }
}

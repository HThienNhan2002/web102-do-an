<?php

namespace App\Support;

use App\Models\DonHang;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TraCuu
{
    // Chuẩn hóa cả từ khóa và dữ liệu trên SQLite để "nhan" tìm được "Nhân".
    private static function chuanChuoi(?string $chuoi): string
    {
        $chuoi = Str::lower(trim($chuoi ?? ''));
        // Chỉ đổi chữ tiếng Việt, giữ cả số, dấu câu và ký tự trong email.
        return preg_replace(
            ['/[àáạảãâầấậẩẫăằắặẳẵ]/u', '/[èéẹẻẽêềếệểễ]/u', '/[ìíịỉĩ]/u',
                '/[òóọỏõôồốộổỗơờớợởỡ]/u', '/[ùúụủũưừứựửữ]/u', '/[ỳýỵỷỹ]/u', '/đ/u'],
            ['a', 'e', 'i', 'o', 'u', 'y', 'd'],
            $chuoi
        ) ?? $chuoi;
    }

    private static function mauTim(string $tuKhoa): string
    {
        $ketNoi = DB::connection();
        if ($ketNoi->getDriverName() === 'sqlite') {
            $pdo = $ketNoi->getPdo();
            $ham = fn (?string $chuoi) => self::chuanChuoi($chuoi);
            if (method_exists($pdo, 'createFunction')) {
                $pdo->createFunction('boxing_chu', $ham, 1);
            } else {
                $pdo->sqliteCreateFunction('boxing_chu', $ham, 1);
            }
            $tuKhoa = self::chuanChuoi($tuKhoa);
        }

        // %, _ và ! do người dùng gõ đều được tìm theo nghĩa đen.
        return '%'.strtr($tuKhoa, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    private static function timTrong(Builder $query, array $cacCot, string $mau): void
    {
        $sqlite = DB::connection()->getDriverName() === 'sqlite';
        $query->where(function (Builder $nhom) use ($cacCot, $mau, $sqlite) {
            // Tên cột chỉ đến từ các danh sách cố định bên dưới. Giá trị luôn được bind.
            foreach ($cacCot as $cot) {
                $bieuThuc = $sqlite ? "boxing_chu({$cot})" : $cot;
                $nhom->orWhereRaw("{$bieuThuc} LIKE ? ESCAPE '!'", [$mau]);
            }
        });
    }

    private static function taiKhoan(?string $mau): Builder
    {
        $query = User::query()->where('is_admin', false);
        if ($mau !== null) {
            self::timTrong($query, ['users.name', 'users.email', 'users.dien_thoai'], $mau);
        }

        return $query;
    }

    public static function khachHang(string $tuKhoa = ''): Builder
    {
        return self::taiKhoan($tuKhoa === '' ? null : self::mauTim($tuKhoa));
    }

    public static function donHang(string $tuKhoa): Builder
    {
        $query = DonHang::query();
        if ($tuKhoa === '') {
            return $query;
        }

        // Có dấu # thì chỉ tra đúng mã, không dò số điện thoại.
        if (str_starts_with($tuKhoa, '#')) {
            $ma = substr($tuKhoa, 1);
            $id = filter_var($ma, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            return ctype_digit($ma) && $id !== false
                ? $query->whereKey($id)
                : $query->whereRaw('1 = 0');
        }

        $mau = self::mauTim($tuKhoa);
        // Một nhóm OR duy nhất, để bộ lọc trạng thái áp dụng cho mọi cách tìm.
        return $query->where(function (Builder $nhom) use ($mau, $tuKhoa) {
            self::timTrong($nhom, ['don_hangs.ho_ten', 'don_hangs.dien_thoai'], $mau);
            $nhom->orWhereIn('user_id', self::taiKhoan($mau)->select('users.id'));
            if (ctype_digit($tuKhoa) && filter_var($tuKhoa, FILTER_VALIDATE_INT) !== false) {
                $nhom->orWhere('don_hangs.id', (int) $tuKhoa);
            }
        });
    }
}

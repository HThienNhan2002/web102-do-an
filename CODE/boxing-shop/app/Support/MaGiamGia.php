<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class MaGiamGia
{
    public const DINH_DANG = '/\A[A-Z0-9][A-Z0-9_-]{2,19}\z/';

    public static function chuanHoa(mixed $ma): string
    {
        return is_string($ma) ? strtoupper(trim($ma)) : '';
    }

    // Đầu vào là kết quả GiaThanhVien::tinhGio. Mỗi đơn chỉ trừ một mã, một lần.
    public static function tinh(array $tien, ?string $ma, bool $quanTri, bool $khoa = false): array
    {
        $tien['tamTinh'] = (int) $tien['tongTien'];
        $tien['maGiamGia'] = $ma;
        $tien['giamTheoMa'] = 0;
        $tien['loiMa'] = null;

        if ($ma === null) {
            return $tien;
        }

        if ($quanTri) {
            $tien['loiMa'] = 'Mã chỉ áp dụng cho khách vãng lai và thành viên.';
            return $tien;
        }
        if (!preg_match(self::DINH_DANG, $ma)) {
            $tien['loiMa'] = 'Nhập mã gồm 3–20 ký tự, bắt đầu bằng chữ hoặc số.';
            return $tien;
        }

        $query = DB::table('ma_giam_gias')->where('ma', $ma);
        if ($khoa) {
            $query->lockForUpdate();
        }
        $quyTac = $query->first();
        if (!$quyTac || !$quyTac->hoat_dong) {
            $tien['loiMa'] = 'Mã không tồn tại hoặc đã ngừng áp dụng.';
            return $tien;
        }

        $mucGiam = (int) $quyTac->so_tien;
        $nguong = (int) $quyTac->toi_thieu;

        if ($mucGiam < 1 || $mucGiam >= $nguong) {
            $tien['loiMa'] = 'Mã này đang tạm ngưng. Vui lòng chọn mã khác.';
            return $tien;
        }
        if ($tien['tamTinh'] < $nguong) {
            $thieu = number_format($nguong - $tien['tamTinh'], 0, ',', '.');
            $tu = number_format($nguong, 0, ',', '.');
            $tien['loiMa'] = "Mã áp dụng từ {$tu} đ sau ưu đãi thành viên. Còn thiếu {$thieu} đ.";
            return $tien;
        }

        $tien['giamTheoMa'] = $mucGiam;
        $tien['tongTien'] = $tien['tamTinh'] - $mucGiam;
        // Mã chỉ chứa chữ, số, gạch nối và gạch dưới. Dấu phân cách không thuộc mã.
        $tien['baoGia'] .= '|'.$ma.':'.$mucGiam.':'.$nguong;

        return $tien;
    }
}

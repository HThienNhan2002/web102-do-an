<?php

namespace App\Support;

use App\Models\DonHang;
use Illuminate\Validation\ValidationException;

final class ThanhToan
{
    // Chỉ cộng phí sau khi đã xét giá thành viên và mã giảm giá.
    public static function tinh(array $tien): array
    {
        $phi = config('thanh_toan.phi_giao_hang');
        if (!is_int($phi) || $phi < 0) {
            throw new \LogicException('Phí giao hàng trong config/thanh_toan.php phải là số nguyên không âm.');
        }

        $tien['phiGiaoHang'] = $tien['tongDoi'] > 0 ? $phi : 0;
        $tien['canTra'] = $tien['tongTien'] + $tien['phiGiaoHang'];
        $tien['baoGia'] .= '|phi:'.$tien['phiGiaoHang'];

        return $tien;
    }

    // Chỉ mô phỏng nội bộ. Không gọi ngân hàng và không thu thập dữ liệu thẻ.
    public static function xacNhan(array $duLieu): string
    {
        // Các yêu cầu từ biểu mẫu cũ chưa có trường phương thức.
        $phuongThuc = $duLieu['phuong_thuc'] ?? 'cod';
        if ($phuongThuc === 'mo_phong' && ($duLieu['ket_qua_mo_phong'] ?? null) !== 'thanh_cong') {
            throw ValidationException::withMessages([
                'thanh_toan' => 'Thanh toán mô phỏng bị từ chối. Giỏ hàng vẫn được giữ. Bạn có thể thử lại hoặc chọn thanh toán khi nhận hàng.',
            ]);
        }

        return $phuongThuc;
    }

    // Đơn đã đặt luôn dùng phí lưu lúc mua, kể cả khi cấu hình đã đổi.
    public static function tongDon(DonHang $don): int
    {
        return (int) $don->tong_tien + (int) $don->phi_giao_hang;
    }

    public static function ten(DonHang $don): string
    {
        return match ($don->phuong_thuc_thanh_toan) {
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'mo_phong' => 'Thanh toán trực tuyến (mô phỏng)',
            default => 'Chưa ghi nhận',
        };
    }

    // COD thu khi hoàn thành. Mọi đơn trực tuyến đã lưu đều đã qua bước mô phỏng thành công.
    public static function trangThai(DonHang $don): string
    {
        return match ($don->phuong_thuc_thanh_toan) {
            'cod' => match ($don->trang_thai) {
                'hoan_thanh' => 'Đã thu tiền',
                'da_huy' => 'Đã hủy, không thu tiền',
                default => 'Chờ thu tiền',
            },
            'mo_phong' => $don->trang_thai === 'da_huy'
                ? 'Đã hoàn tiền (mô phỏng)'
                : 'Đã thanh toán (mô phỏng)',
            default => 'Chưa ghi nhận',
        };
    }
}

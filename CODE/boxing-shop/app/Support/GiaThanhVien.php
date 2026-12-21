<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class GiaThanhVien
{
    private function __construct(
        public readonly int $mucCaiDat,
        public readonly int $phanTram,
    ) {
    }

    public static function mucGiam(): int
    {
        return (int) DB::table('gia_thanh_vien')->where('id', 1)->value('phan_tram');
    }

    public static function cho(?User $nguoiDung): self
    {
        $muc = self::mucGiam();
        $laThanhVien = $nguoiDung !== null && !$nguoiDung->is_admin;

        return new self($muc, $laThanhVien ? $muc : 0);
    }

    // Làm tròn giá bán của một đôi đến đồng gần nhất, nửa đồng làm tròn lên.
    // Chia phần nguyên trước để không phải nhân cả giá lớn với 100.
    public static function giaSauGiam(int $giaGoc, int $phanTram): int
    {
        $conLai = 100 - $phanTram;
        $gia = intdiv($giaGoc, 100) * $conLai
            + intdiv(($giaGoc % 100) * $conLai + 50, 100);

        return $giaGoc > 0 ? max(1, $gia) : 0;
    }

    public function donGia(int $giaGoc): int
    {
        return self::giaSauGiam($giaGoc, $this->phanTram);
    }

    // Dùng cùng phép tính ở giỏ hàng, trang xác nhận và lúc ghi đơn.
    public function tinhGio(iterable $sanPhams, array $gioHang): array
    {
        $donGia = [];
        $giaGoc = 0;
        $tongTien = 0;
        $tongDoi = 0;
        $cacDong = [];

        foreach ($sanPhams as $sp) {
            $soDoi = (int) ($gioHang[$sp->id] ?? 0);
            $donGia[$sp->id] = $this->donGia((int) $sp->gia);
            $giaGoc += $soDoi * $sp->gia;
            $tongTien += $soDoi * $donGia[$sp->id];
            $tongDoi += $soDoi;
            $cacDong[$sp->id] = $sp->id.'-'.$soDoi.'-'.$sp->gia;
        }

        // Đối chiếu với thông tin đã hiển thị, bất kể thứ tự truy vấn.
        ksort($cacDong);

        return [
            'donGia' => $donGia,
            'tongDoi' => $tongDoi,
            'giaGoc' => $giaGoc,
            'giam' => $giaGoc - $tongTien,
            'tongTien' => $tongTien,
            'baoGia' => $this->phanTram.'|'.implode('|', $cacDong),
        ];
    }
}

<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DoanhThu
{
    public const MUI_GIO = 'Asia/Ho_Chi_Minh';

    // Mỗi đơn giữ số tiền sau ưu đãi lúc mua. Phí giao hàng lưu ở cột riêng.
    private static function daHoanThanh(): Builder
    {
        return DB::table('don_hangs')->where('trang_thai', 'hoan_thanh');
    }

    // Chọn theo ngày hoàn thành ở Việt Nam. Đầu kỳ được tính, đầu kỳ kế tiếp bị loại.
    private static function trongKhoang(CarbonImmutable $tu, CarbonImmutable $den): Builder
    {
        $muiGioLuu = config('app.timezone');

        return self::daHoanThanh()
            ->where('hoan_thanh_luc', '>=', $tu->setTimezone($muiGioLuu)->toDateTimeString())
            ->where('hoan_thanh_luc', '<', $den->setTimezone($muiGioLuu)->toDateTimeString());
    }

    public static function cacKy(CarbonImmutable $ngay): array
    {
        $dauNgay = $ngay->setTimezone(self::MUI_GIO)->startOfDay();
        $dauThang = $dauNgay->startOfMonth();

        return [
            'tat_ca' => self::daHoanThanh(),
            'ngay' => self::trongKhoang($dauNgay, $dauNgay->addDay()),
            'thang' => self::trongKhoang($dauThang, $dauThang->addMonth()),
        ];
    }

    public static function tongHop(array $cacKy): array
    {
        $tongHop = [];
        foreach ($cacKy as $ma => $truyVan) {
            // Sao chép truy vấn để bên báo cáo vẫn dùng được truy vấn gốc cho bảng chi tiết.
            $ketQua = (clone $truyVan)
                ->selectRaw('COUNT(*) AS so_don, COALESCE(SUM(tong_tien), 0) AS doanh_thu')
                ->first();

            $tongHop[$ma] = [
                'so_don' => (int) $ketQua->so_don,
                'doanh_thu' => (int) $ketQua->doanh_thu,
            ];
        }

        return $tongHop;
    }

    public static function bayNgay(CarbonImmutable $ngay): array
    {
        $cuoi = $ngay->setTimezone(self::MUI_GIO)->startOfDay();
        $dau = $cuoi->subDays(6);
        $ketQua = [];
        for ($i = 0; $i < 7; $i++) {
            $moc = $dau->addDays($i);
            $ketQua[$moc->toDateString()] = [
                'nhan' => $moc->format('d/m'),
                'so_don' => 0,
                'doanh_thu' => 0,
            ];
        }

        // Đọc đúng hai cột trong một lần truy vấn, không nối với các dòng sản phẩm.
        $donHang = self::trongKhoang($dau, $cuoi->addDay())
            ->select('hoan_thanh_luc', 'tong_tien')->cursor();

        foreach ($donHang as $don) {
            $khoa = CarbonImmutable::parse($don->hoan_thanh_luc, config('app.timezone'))
                ->setTimezone(self::MUI_GIO)->toDateString();
            $ketQua[$khoa]['so_don']++;
            $ketQua[$khoa]['doanh_thu'] += (int) $don->tong_tien;
        }

        return $ketQua;
    }
}

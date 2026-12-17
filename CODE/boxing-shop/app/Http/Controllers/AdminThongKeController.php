<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminThongKeController extends Controller
{
    private const MUI_GIO = 'Asia/Ho_Chi_Minh';

    public function index(Request $request)
    {
        $duLieu = $request->validate([
            'ngay' => ['nullable', 'date_format:Y-m-d'],
            'ky' => ['nullable', 'string', 'in:tat_ca,ngay,thang'],
        ], [
            'ngay.date_format' => 'Vui lòng chọn ngày hợp lệ.',
            'ky.in' => 'Kỳ thống kê không hợp lệ.',
            'ky.string' => 'Kỳ thống kê không hợp lệ.',
        ]);

        $homNay = now(self::MUI_GIO)->toDateString();
        $ngay = CarbonImmutable::parse($duLieu['ngay'] ?? $homNay, self::MUI_GIO)->startOfDay();
        $dauThang = $ngay->startOfMonth();
        $ky = $duLieu['ky'] ?? (isset($duLieu['ngay']) ? 'ngay' : 'tat_ca');

        $tieuDe = [
            'tat_ca' => 'Tất cả thời gian',
            'ngay' => 'Ngày '.$ngay->format('d/m/Y'),
            'thang' => 'Tháng '.$ngay->format('m/Y'),
        ];

        $tatCa = DB::table('don_hangs')->where('trang_thai', 'hoan_thanh');
        $cacKy = [
            'tat_ca' => $tatCa,
            'ngay' => $this->trongKhoang(clone $tatCa, $ngay, $ngay->addDay()),
            'thang' => $this->trongKhoang(clone $tatCa, $dauThang, $dauThang->addMonth()),
        ];

        // Mỗi đơn chỉ đóng góp một lần vào doanh thu, dù có nhiều dòng sản phẩm.
        $tongHop = [];
        foreach ($cacKy as $ma => $truyVan) {
            $ketQua = (clone $truyVan)
                ->selectRaw('COUNT(*) AS so_don, COALESCE(SUM(tong_tien), 0) AS doanh_thu')
                ->first();

            $tongHop[$ma] = [
                'so_don' => (int) $ketQua->so_don,
                'doanh_thu' => (int) $ketQua->doanh_thu,
            ];
        }

        // Chi tiết dùng đơn giá tại lúc đặt hàng, kể cả khi giá bán hiện tại đã đổi.
        $donTrongKy = $cacKy[$ky];
        $sanPham = DB::table('chi_tiet_don_hangs as ct')
            ->leftJoin('san_phams as sp', 'sp.id', '=', 'ct.san_pham_id')
            ->whereIn('ct.don_hang_id', (clone $donTrongKy)->select('id'))
            ->select('ct.san_pham_id', 'sp.ten')
            ->selectRaw('SUM(ct.so_luong) AS so_doi, SUM(ct.so_luong * ct.don_gia) AS thanh_tien')
            ->groupBy('ct.san_pham_id', 'sp.ten')
            ->orderByDesc('so_doi')
            ->orderByDesc('thanh_tien')
            ->orderBy('ct.san_pham_id')
            ->get();

        $donGanDay = (clone $donTrongKy)
            ->orderByDesc('hoan_thanh_luc')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'hoan_thanh_luc', 'tong_tien']);

        foreach ($donGanDay as $don) {
            $don->thoi_gian = $don->hoan_thanh_luc
                ? CarbonImmutable::parse($don->hoan_thanh_luc, config('app.timezone'))
                    ->setTimezone(self::MUI_GIO)->format('d/m/Y H:i')
                : 'Chưa rõ thời điểm';
        }

        return view('admin.thong-ke.index', [
            'ngayChon' => $ngay->toDateString(),
            'homNay' => $homNay,
            'ky' => $ky,
            'tieuDe' => $tieuDe,
            'tongHop' => $tongHop,
            'soDoi' => (int) $sanPham->sum('so_doi'),
            'banChay' => $sanPham->take(5),
            'donGanDay' => $donGanDay,
        ]);
    }

    private function trongKhoang(Builder $query, CarbonImmutable $tu, CarbonImmutable $den): Builder
    {
        // Khoảng [đầu kỳ, đầu kỳ sau) theo giờ Việt Nam, đổi sang múi giờ lưu của ứng dụng.
        $muiGioLuu = config('app.timezone');

        return $query
            ->where('hoan_thanh_luc', '>=', $tu->setTimezone($muiGioLuu)->toDateTimeString())
            ->where('hoan_thanh_luc', '<', $den->setTimezone($muiGioLuu)->toDateTimeString());
    }
}

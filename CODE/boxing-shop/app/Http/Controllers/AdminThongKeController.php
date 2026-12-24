<?php

namespace App\Http\Controllers;

use App\Support\DoanhThu;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminThongKeController extends Controller
{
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

        $homNay = now(DoanhThu::MUI_GIO)->toDateString();
        $ngay = CarbonImmutable::parse($duLieu['ngay'] ?? $homNay, DoanhThu::MUI_GIO)->startOfDay();
        $ky = $duLieu['ky'] ?? (isset($duLieu['ngay']) ? 'ngay' : 'tat_ca');

        $tieuDe = [
            'tat_ca' => 'Tất cả thời gian',
            'ngay' => 'Ngày '.$ngay->format('d/m/Y'),
            'thang' => 'Tháng '.$ngay->format('m/Y'),
        ];

        $cacKy = DoanhThu::cacKy($ngay);
        $tongHop = DoanhThu::tongHop($cacKy);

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
                    ->setTimezone(DoanhThu::MUI_GIO)->format('d/m/Y H:i')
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
}

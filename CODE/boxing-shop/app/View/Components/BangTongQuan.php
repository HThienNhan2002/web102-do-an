<?php

namespace App\View\Components;

use App\Models\DonHang;
use App\Support\DoanhThu;
use App\Support\TrangThaiDonHang;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\Component;
use Illuminate\View\View;

class BangTongQuan extends Component
{
    // Giữ lại ba số đếm do trang /admin hiện có truyền sang.
    public function __construct(
        public int $tongDonHang,
        public int $tongKhachHang,
        public int $tongSanPham,
    ) {}

    public function render(): View
    {
        abort_unless((bool) auth()->user()?->is_admin, 403);

        $homNay = CarbonImmutable::instance(now(DoanhThu::MUI_GIO))->startOfDay();
        $tongHop = DoanhThu::tongHop(DoanhThu::cacKy($homNay));
        $bayNgay = DoanhThu::bayNgay($homNay);
        $tienTheoNgay = array_column($bayNgay, 'doanh_thu');

        $soDon = DB::table('don_hangs')->select('trang_thai')
            ->selectRaw('COUNT(*) AS so_don')->groupBy('trang_thai')
            ->pluck('so_don', 'trang_thai');

        // Màn hình tổng quan không cần số điện thoại hoặc địa chỉ người nhận.
        $donMoi = DonHang::query()->orderByDesc('id')->limit(5)->get([
            'id', 'created_at', 'ho_ten', 'trang_thai', 'tong_tien', 'phi_giao_hang',
        ]);

        return view('components.bang-tong-quan', [
            'homNay' => $homNay,
            'tongHop' => $tongHop,
            'bayNgay' => $bayNgay,
            'tienBayNgay' => array_sum($tienTheoNgay),
            'dinh' => max($tienTheoNgay),
            'soDonBayNgay' => array_sum(array_column($bayNgay, 'so_don')),
            'tenTrangThai' => TrangThaiDonHang::TEN,
            'soDon' => $soDon,
            'donMoi' => $donMoi,
        ]);
    }
}

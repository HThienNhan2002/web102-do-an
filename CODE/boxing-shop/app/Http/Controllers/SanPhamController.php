<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Support\GiaThanhVien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SanPhamController extends Controller
{
    public function index(Request $request)
    {
        $bangGia = GiaThanhVien::cho($request->user());
        $kiemTra = Validator::make($request->query(), [
            'tu_khoa' => ['nullable', 'string', 'max:255'],
            'gia_tu' => ['nullable', 'integer', 'min:0'],
            'gia_den' => ['nullable', 'integer', 'min:0'],
        ], [
            'tu_khoa.*' => 'Nhập từ khóa tối đa 255 ký tự.',
            'gia_tu.*' => 'Giá từ phải là số nguyên không âm.',
            'gia_den.*' => 'Giá đến phải là số nguyên không âm.',
        ]);

        $thongBao = null;
        $giaTu = $request->query('gia_tu');
        $giaDen = $request->query('gia_den');
        $danhSachSanPham = collect();

        if ($kiemTra->fails()) {
            $thongBao = $kiemTra->errors()->first();
        } elseif (filled($giaTu) && filled($giaDen) && $giaTu > $giaDen) {
            $thongBao = 'Giá đến phải lớn hơn hoặc bằng giá từ.';
        } else {
            $query = SanPham::query();
            if ($request->filled('tu_khoa')) {
                $query->where('ten', 'like', '%'.$request->query('tu_khoa').'%');
            }
            if ($request->boolean('con_hang')) {
                $query->where('tonkho', '>', 0);
            }

            // Cửa hàng có ít mẫu. Lọc bằng đúng đơn giá hiển thị, kể cả khi làm tròn.
            $danhSachSanPham = $query->get()->filter(function ($sp) use ($giaTu, $giaDen, $bangGia) {
                $gia = $bangGia->donGia((int) $sp->gia);

                return (!filled($giaTu) || $gia >= $giaTu)
                    && (!filled($giaDen) || $gia <= $giaDen);
            })->values();
        }

        return view('welcome', [
            'danhSachSanPham' => $danhSachSanPham,
            'tenCuaHang' => 'Boxing Shop',
            'tongSoMau' => $danhSachSanPham->count(),
            'thongBao' => $thongBao,
            'bangGia' => $bangGia,
        ]);
    }

    public function show(Request $request, $oz)
    {
        $sanPham = SanPham::where('oz', $oz)->firstOrFail();
        $bangGia = GiaThanhVien::cho($request->user());

        return view('chi-tiet', [
            'sanPham' => $sanPham,
            'bangGia' => $bangGia,
            'donGia' => $bangGia->donGia((int) $sanPham->gia),
        ]);
    }
}

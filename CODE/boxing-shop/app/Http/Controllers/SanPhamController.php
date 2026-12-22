<?php

namespace App\Http\Controllers;

use App\Support\TrungBay;
use App\Support\GiaThanhVien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SanPhamController extends Controller
{
    public function index(Request $request)
    {
        $bangGia = GiaThanhVien::cho($request->user());
        $danhMucs = TrungBay::danhMucCongKhai();
        $boLoc = $request->query();
        $kiemTra = Validator::make($boLoc, [
            'danh_muc' => ['nullable', 'integer', 'min:1'],
            'tu_khoa' => ['nullable', 'string', 'max:255'],
            'gia_tu' => ['nullable', 'integer', 'min:0'],
            'gia_den' => ['nullable', 'integer', 'min:0'],
        ], [
            'danh_muc.*' => 'Vui lòng chọn một danh mục hợp lệ.',
            'tu_khoa.*' => 'Nhập từ khóa tối đa 255 ký tự.',
            'gia_tu.*' => 'Giá từ phải là số nguyên không âm.',
            'gia_den.*' => 'Giá đến phải là số nguyên không âm.',
        ]);

        $thongBao = null;
        $giaTu = $boLoc['gia_tu'] ?? null;
        $giaDen = $boLoc['gia_den'] ?? null;
        $maDanhMuc = $boLoc['danh_muc'] ?? null;
        $dangChon = null;
        $danhSachSanPham = collect();

        if ($kiemTra->fails()) {
            $thongBao = $kiemTra->errors()->first();
        } elseif (filled($maDanhMuc) && !$danhMucs->has((int) $maDanhMuc)) {
            $thongBao = 'Danh mục này không còn mẫu nào hiển thị. Hãy xóa lọc hoặc chọn danh mục khác.';
        } elseif (filled($giaTu) && filled($giaDen) && $giaTu > $giaDen) {
            $thongBao = 'Giá đến phải lớn hơn hoặc bằng giá từ.';
        } else {
            $query = TrungBay::dangBan();
            if (filled($maDanhMuc)) {
                $dangChon = (int) $maDanhMuc;
                $query->where('tb.danh_muc_id', $dangChon);
            }
            if ($request->filled('tu_khoa')) {
                $query->where('san_phams.ten', 'like', '%'.$request->query('tu_khoa').'%');
            }
            if ($request->boolean('con_hang')) {
                $query->where('san_phams.tonkho', '>', 0);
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
            'danhMucs' => $danhMucs,
            'dangChon' => $dangChon,
            'tenCuaHang' => 'Boxing Shop',
            'tongSoMau' => $danhSachSanPham->count(),
            'thongBao' => $thongBao,
            'bangGia' => $bangGia,
        ]);
    }

    public function show(Request $request, $oz)
    {
        $sanPham = TrungBay::dangBan()->where('san_phams.oz', $oz)->firstOrFail();
        $bangGia = GiaThanhVien::cho($request->user());

        return view('chi-tiet', [
            'sanPham' => $sanPham,
            'bangGia' => $bangGia,
            'donGia' => $bangGia->donGia((int) $sanPham->gia),
        ]);
    }
}

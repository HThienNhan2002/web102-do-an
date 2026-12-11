<?php

namespace App\Http\Controllers;

use App\Models\SanPham;

use Illuminate\Http\Request;

class GioHangController extends Controller
{
    public function index()
    {
        $gioHang = session()->get('gio_hang', []);
        $danhSachSanPham = SanPham::whereIn('id', array_keys($gioHang))->get();

        return view('gio-hang', [
            'gioHang' => $gioHang,
            'danhSachSanPham' => $danhSachSanPham,
        ]);
    }
    public function them($id)
    {
        $sanPham = SanPham::findOrFail($id);

        $duLieu = request()->validate([
            'so_luong' => ['required', 'integer', 'min:1'],
        ]);
        $soLuongThem = (int) $duLieu['so_luong'];

        $gioHang = session()->get('gio_hang', []);
        $soDangCo = $gioHang[$sanPham->id] ?? 0;
        $tongSauKhiThem = $soDangCo + $soLuongThem;

        if ($tongSauKhiThem > $sanPham->tonkho) {
            return back()
                ->withErrors(['so_luong' => 'Số đôi trong giỏ cộng với số muốn thêm vượt tồn kho.'])
                ->withInput();
        }

        $gioHang[$sanPham->id] = $tongSauKhiThem;
        session()->put('gio_hang', $gioHang);

        return redirect('/gio-hang');
    }
    public function xoa($id)
    {
        $gioHang = session()->get('gio_hang', []);
        unset($gioHang[$id]);
        session()->put('gio_hang', $gioHang);

        return redirect('/gio-hang');
    }
    public function capNhat($id)
    {
        $gioHang = session()->get('gio_hang', []);
        abort_unless(isset($gioHang[$id]), 404);

        $sanPham = SanPham::findOrFail($id);

        $duLieu = request()->validate([
            'so_luong' => ['required', 'integer', 'min:1', 'max:' . $sanPham->tonkho],
        ], [
            'so_luong.max' => 'Số lượng vượt tồn kho.',
        ]);

        $gioHang[$id] = (int) $duLieu['so_luong'];
        session()->put('gio_hang', $gioHang);

        return redirect('/gio-hang');
    }
}
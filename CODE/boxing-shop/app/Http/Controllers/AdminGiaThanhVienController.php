<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Support\GiaThanhVien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminGiaThanhVienController extends Controller
{
    public function edit()
    {
        $muc = GiaThanhVien::mucGiam();
        $mau = SanPham::orderBy('id')->first(['ten', 'gia']);

        return view('admin.gia-thanh-vien', [
            'muc' => $muc,
            'mau' => $mau,
            'giaMau' => $mau ? GiaThanhVien::giaSauGiam((int) $mau->gia, $muc) : null,
        ]);
    }

    public function capNhat(Request $request)
    {
        $duLieu = $request->validate([
            'phan_tram' => ['bail', 'required', 'integer', 'between:0,99'],
        ], [
            'phan_tram.required' => 'Nhập mức giảm. Nhập 0 để tắt ưu đãi.',
            'phan_tram.integer' => 'Mức giảm phải là số nguyên.',
            'phan_tram.between' => 'Mức giảm phải từ 0 đến 99%.',
        ]);

        $muc = (int) $duLieu['phan_tram'];
        DB::table('gia_thanh_vien')->updateOrInsert(['id' => 1], ['phan_tram' => $muc]);

        return redirect()->route('admin.gia-thanh-vien.edit')->with('thong_bao', $muc === 0
            ? 'Đã tắt ưu đãi thành viên.'
            : "Đã lưu mức giảm {$muc}% cho thành viên.");
    }
}

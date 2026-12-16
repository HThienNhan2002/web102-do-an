<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Models\DonHang;
use App\Models\User;

class AdminController extends Controller
{
    public function index()
    {
        $tongSanPham = SanPham::count();
        $tongDonHang = DonHang::count();
        $tongKhachHang = User::where('is_admin', false)->count();
        $tongGiaTriDon = DonHang::sum('tong_tien');

        return view('admin.index', [
            'tongSanPham' => $tongSanPham,
            'tongDonHang' => $tongDonHang,
            'tongKhachHang' => $tongKhachHang,
            'tongGiaTriDon' => $tongGiaTriDon
        ]);
    }
}
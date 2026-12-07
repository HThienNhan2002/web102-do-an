<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SanPhamController extends Controller
{
    public function index()
    {
        $danhSachSanPham = config('san_pham');
        $tenCuaHang = "Boxing Shop";
        $tongSoMau = count($danhSachSanPham);
        $tongtien = 0;
        $tongsoluong=0;
        foreach ($danhSachSanPham as $sanPham){
            $tongtien+=$sanPham['gia']*$sanPham['soluong'];
            $tongsoluong+=$sanPham['soluong'];
        }
        return view('welcome', 
            [
            'danhSachSanPham' => $danhSachSanPham,
            'tenCuaHang' => $tenCuaHang,
            'tongSoMau' => $tongSoMau,
            'tongTien' => $tongtien,
            'tongSoLuong' => $tongsoluong
            ]);
    }

    public function show($oz){
        $danhSachSanPham = config('san_pham');
        foreach ($danhSachSanPham as $sanPham){
            if ($sanPham['oz']==$oz){
                return view('chi-tiet', ['sanPham' => $sanPham]);
            }
        }
        abort(404);
    }
}

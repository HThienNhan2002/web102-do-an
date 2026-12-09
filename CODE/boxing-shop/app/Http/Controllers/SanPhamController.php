<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SanPham;

class SanPhamController extends Controller
{
    public function index()
    {
        $tuKhoa = request('tu_khoa');
        $conHang = request('con_hang');
        $giaTu = request('gia_tu');
        $giaDen = request('gia_den');
        $thongBao=null;
        if (filled($giaTu)&&filled($giaDen)&& $giaTu > $giaDen){
            $thongBao="Giá đến phải lớn hơn hoặc bằng giá từ.";
        }
        $query = SanPham::query();
        if (filled($tuKhoa)){
            $query->where('ten', 'like', "%$tuKhoa%");
        } 
        if ($conHang) {
            $query->where('tonkho', '>', 0);
        }
        if (filled($giaTu)){
            $query->where('gia', '>=', $giaTu);
        }
        if (filled($giaDen)){
            $query->where('gia', '<=', $giaDen);
        }
        if (filled($thongBao)){
            $danhSachSanPham=collect();
        } else{
            $danhSachSanPham=$query->get();
        }
        $tenCuaHang = "Boxing Shop";
        $tongSoMau = count($danhSachSanPham);
        // $tongtien = 0;
        // $tongsoluong=0;
        // foreach ($danhSachSanPham as $sanPham){
        //     $tongtien+=$sanPham['gia']*$sanPham['soluong'];
        //     $tongsoluong+=$sanPham['soluong'];
        // }
        return view('welcome', 
            [
            'danhSachSanPham' => $danhSachSanPham,
            'tenCuaHang' => $tenCuaHang,
            'tongSoMau' => $tongSoMau,
            'thongBao' => $thongBao,
            // 'tongTien' => $tongtien,
            // 'tongSoLuong' => $tongsoluong
            ]);
    }

    public function show($oz){
        // $danhSachSanPham = SanPham::all();
        $sanPham=SanPham::where('oz', '=', $oz)->firstOrFail();
        return view('chi-tiet', ['sanPham' => $sanPham]);
 
        // foreach ($danhSachSanPham as $sanPham){
        //     if ($sanPham['oz']==$oz){
        //          return view('chi-tiet', ['sanPham' => $sanPham]);
        //     }
        // }
        // abort(404);
    }
}

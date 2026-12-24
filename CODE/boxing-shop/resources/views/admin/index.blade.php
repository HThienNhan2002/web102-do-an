@extends('admin.khung')
@section('tieu_de', 'Trang quản trị')

@section('noi_dung')
    <x-bang-tong-quan
        :tong-don-hang="$tongDonHang"
        :tong-khach-hang="$tongKhachHang"
        :tong-san-pham="$tongSanPham"
    />
@endsection

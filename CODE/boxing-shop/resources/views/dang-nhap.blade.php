@extends('cua-hang.khung')
@section('tieu_de', 'Đăng nhập')

@section('noi_dung')
    @include('cua-hang.bieu-mau-tai-khoan', ['dangKy' => false])
@endsection

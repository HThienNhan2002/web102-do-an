@extends('cua-hang.khung')
@section('tieu_de', 'Đăng ký tài khoản')

@section('noi_dung')
    @include('cua-hang.bieu-mau-tai-khoan', ['dangKy' => true])
@endsection

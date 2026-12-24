<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang quản trị Boxing Shop</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('boxing/bieu-tuong.svg') }}">
    <link rel="stylesheet" href="{{ asset('boxing/admin-tong-quan.css') }}">
</head>
<body>
    @include('admin.tong-quan.bieu-tuong')
    <a href="#noi-dung" class="bo-qua">Đến nội dung chính</a>
    <header>
        <div class="khung tren">
            <a class="logo" href="{{ route('admin.index') }}" aria-label="Trang quản trị Boxing Shop">
                <img src="{{ asset('boxing/bieu-tuong.svg') }}" width="38" height="32" alt="">
                <span>BOXING <b>SHOP</b></span>
            </a>
            <span class="vai-tro">Quản trị</span>
            <div class="tai-khoan">
                <span class="ten-admin">{{ auth()->user()->name }}</span>
                <a href="{{ url('/') }}" class="cua-hang" aria-label="Xem cửa hàng">
                    <svg aria-hidden="true"><use href="#i-store"/></svg>
                    <span>Cửa hàng</span>
                </a>
                <form method="POST" action="{{ route('dang-xuat') }}">
                    @csrf
                    <button type="submit" aria-label="Đăng xuất">
                        <svg aria-hidden="true"><use href="#i-out"/></svg>
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <div class="dieu-huong">
        <div class="khung">
            <div class="menu-rong">@include('admin.tong-quan.menu')</div>
            <details class="menu-gon">
                <summary>
                    <svg aria-hidden="true"><use href="#i-menu"/></svg>
                    Menu quản trị
                    <svg aria-hidden="true" class="mui-ten"><use href="#i-next"/></svg>
                </summary>
                @include('admin.tong-quan.menu')
            </details>
        </div>
    </div>

    <main id="noi-dung" class="khung">
        @if (session('thong_bao'))
            <p class="bao thanh-cong" role="status">{{ session('thong_bao') }}</p>
        @endif
        @if ($errors->any())
            <p class="bao loi" role="alert">{{ $errors->first() }}</p>
        @endif

        <x-bang-tong-quan
            :tong-don-hang="$tongDonHang"
            :tong-khach-hang="$tongKhachHang"
            :tong-san-pham="$tongSanPham"
        />
    </main>
</body>
</html>

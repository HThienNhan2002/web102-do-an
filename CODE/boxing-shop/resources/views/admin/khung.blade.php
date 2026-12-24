<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu_de') · Boxing Shop</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('boxing/bieu-tuong.svg') }}">
    <link rel="stylesheet" href="{{ asset('boxing/admin-tong-quan.css') }}">
    @stack('css_admin')
    <link rel="stylesheet" href="{{ asset('boxing/admin-quan-ly.css') }}">
    <script src="{{ asset('boxing/admin-quan-ly.js') }}" defer></script>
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
            <button type="button" id="nut-menu" hidden aria-controls="menu-admin" aria-expanded="false">
                <svg aria-hidden="true"><use href="#i-menu"/></svg>
                Menu quản trị
                <svg class="qt-mui" aria-hidden="true"><use href="#i-next"/></svg>
            </button>
            @include('admin.tong-quan.menu')
        </div>
    </div>

    <main id="noi-dung" tabindex="-1" class="khung {{ request()->routeIs('admin.index') ? 'qt-tong' : 'qt' }}">
        @if (session('thong_bao'))
            <p class="bao thanh-cong" role="status">{{ session('thong_bao') }}</p>
        @endif
        @php
            $loiQuanTri = session('errors', $errors);
        @endphp
        @if (session('loi'))
            <p class="bao loi" role="alert">{{ session('loi') }}</p>
        @elseif ($loiQuanTri->any())
            <p class="bao loi" role="alert">{{ $loiQuanTri->first() }}</p>
        @endif

        @yield('noi_dung')
    </main>
</body>
</html>

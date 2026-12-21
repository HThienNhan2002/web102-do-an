<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu_de', 'Găng tay boxing') · Boxing Shop</title>
    <link rel="icon" href="{{ asset('boxing/bieu-tuong.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('boxing/cua-hang.css') }}">
    <link rel="stylesheet" href="{{ asset('boxing/gia-thanh-vien.css') }}">
    <script src="{{ asset('boxing/cua-hang.js') }}" defer></script>
</head>
<body>
    @php
        $nguoiDung = \Illuminate\Support\Facades\Auth::user();
        $gioHienTai = (array) session('gio_hang', []);
        $soDoiTrongGio = array_sum($gioHienTai);
    @endphp
    <a class="bo-qua" href="#noi-dung">Đến nội dung chính</a>
    <header class="dau-trang" id="dau-trang">
        <div class="khung thanh-dieu-huong">
            <a class="thuong-hieu" href="{{ url('/') }}" aria-label="Boxing Shop, trang chủ">
                <img src="{{ asset('boxing/bieu-tuong.svg') }}" width="40" height="34" alt="">
                <span>BOXING <b>SHOP</b></span>
            </a>
            <nav class="lien-ket" aria-label="Điều hướng chính">
                <a href="{{ url('/') }}" @if (request()->is('/')) aria-current="page" @endif>Trang chủ</a>
                <a href="{{ url('/') }}#san-pham">Sản phẩm</a>
                <a href="{{ url('/lich-su-don-hang') }}">Đơn hàng</a>
                @if ($nguoiDung?->is_admin)
                    <a href="{{ url('/admin') }}">Quản trị</a>
                @endif
            </nav>
            <div class="chuc-nang">
                <details class="tai-khoan" id="tai-khoan">
                    <summary aria-label="Tài khoản">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="7.5" r="4"/><path d="M4.5 21v-1a7.5 5.5 0 0 1 15 0v1"/>
                        </svg>
                        <span class="ten-nguoi-dung">{{ $nguoiDung?->name ?? 'Tài khoản' }}</span>
                        <svg class="chevron icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="bang-tai-khoan">
                        @auth
                            <strong>{{ $nguoiDung->name }}</strong>
                            <a href="{{ url('/ho-so') }}" @if (request()->is('ho-so')) aria-current="page" @endif>Hồ sơ của tôi</a>
                            @if ($nguoiDung->is_admin)
                                <a href="{{ url('/admin') }}">Trang quản trị</a>
                            @endif
                            <a href="{{ url('/lich-su-don-hang') }}">Lịch sử đơn hàng</a>
                            <form method="POST" action="{{ url('/dang-xuat') }}">
                                @csrf
                                <button type="submit">Đăng xuất</button>
                            </form>
                        @else
                            <a href="{{ url('/dang-nhap') }}">Đăng nhập</a>
                            <a href="{{ url('/dang-ky') }}">Đăng ký</a>
                        @endauth
                    </div>
                </details>
                <a class="gio" href="{{ url('/gio-hang') }}" aria-label="Giỏ hàng có {{ $soDoiTrongGio }} đôi">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 7h16l1 14H3L4 7Z"/><path d="M8.5 9V6a3.5 3.5 0 0 1 7 0v3"/>
                    </svg>
                    <span class="nhan-gio">Giỏ hàng</span>
                    <span class="dem-gio" data-so-doi="{{ $soDoiTrongGio }}">{{ $soDoiTrongGio }}</span>
                </a>
            </div>
        </div>
    </header>

    @if (session('thong_bao'))
        <div class="khung"><p role="status" class="thong-bao">{{ session('thong_bao') }}</p></div>
    @endif

    <main id="noi-dung">
        @yield('noi_dung')
    </main>

    <footer class="chan-trang">
        <div class="khung">
            <a class="thuong-hieu" href="{{ url('/') }}">
                <img src="{{ asset('boxing/bieu-tuong.svg') }}" width="32" height="27" alt="">
                <span>BOXING SHOP</span>
            </a>
            <a href="{{ url('/gio-hang') }}">Giỏ hàng</a>
            <a href="{{ url('/lich-su-don-hang') }}">Lịch sử đơn hàng</a>
            <a href="#dau-trang">Đầu trang ↑</a>
        </div>
    </footer>
</body>
</html>

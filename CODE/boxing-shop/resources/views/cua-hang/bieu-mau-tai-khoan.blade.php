<link rel="stylesheet" href="{{ asset('boxing/tai-khoan.css') }}">
<script src="{{ asset('boxing/tai-khoan.js') }}" defer></script>

@php
    $duongDan = $dangKy ? url('/dang-ky') : url('/dang-nhap');
    $tenCu = old('name', '');
    $emailCu = old('email', '');
@endphp

<div class="khung tk-trang">
    <div class="tk-anh" aria-hidden="true">
        <p>Sẵn sàng<br><span>lên đài.</span></p>
    </div>
    <section class="tk-noi-dung" aria-labelledby="tk-tieu-de">
        <p class="chu-nho">Tài khoản Boxing Shop</p>
        <h1 id="tk-tieu-de">{{ $dangKy ? 'Đăng ký tài khoản' : 'Đăng nhập' }}</h1>

        @if ($errors->any())
            <div class="loi" id="tk-loi" role="alert">
                @foreach ($errors->all() as $loi)
                    <p>{{ $loi }}</p>
                @endforeach
            </div>
        @elseif (session('loi'))
            <p class="loi" role="alert">{{ session('loi') }}</p>
        @endif

        <form method="POST" action="{{ $duongDan }}" data-tk-form>
            @csrf
            @if ($dangKy)
                <div class="tk-truong">
                    <label for="tk-ten">Họ và tên</label>
                    <input id="tk-ten" name="name" type="text" autocomplete="name"
                           value="{{ is_string($tenCu) ? $tenCu : '' }}" maxlength="100" required
                           @if ($errors->has('name')) aria-invalid="true" aria-describedby="tk-loi" @endif>
                </div>
            @endif

            <div class="tk-truong">
                <label for="tk-email">Email</label>
                <input id="tk-email" name="email" type="email" inputmode="email" spellcheck="false"
                       autocomplete="username" autocapitalize="none" placeholder="ban@example.com"
                       value="{{ is_string($emailCu) ? $emailCu : '' }}" maxlength="255" required
                       @if ($errors->has('email')) aria-invalid="true" aria-describedby="tk-loi" @endif>
            </div>

            @include('cua-hang.o-mat-khau', ['truong' => 'password', 'nhan' => 'Mật khẩu'])
            @if ($dangKy)
                @include('cua-hang.o-mat-khau', ['truong' => 'password_confirmation', 'nhan' => 'Nhập lại mật khẩu'])
                <p class="tk-canh-bao" id="tk-khong-khop" role="alert" hidden>Hai mật khẩu chưa khớp.</p>
            @endif

            <button class="nut nut-do tk-gui" type="submit">
                {{ $dangKy ? 'Đăng ký' : 'Đăng nhập' }}
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 12h16m-7-7 7 7-7 7"/>
                </svg>
            </button>
        </form>

        <p class="tk-chuyen">
            @if ($dangKy)
                Đã có tài khoản? <a href="{{ url('/dang-nhap') }}">Đăng nhập</a>
            @else
                Chưa có tài khoản? <a href="{{ url('/dang-ky') }}">Đăng ký</a>
            @endif
        </p>
        <a class="tk-quay-lai" href="{{ url('/') }}">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
            Quay lại trang chủ
        </a>
    </section>
</div>

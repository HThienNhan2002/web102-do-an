<h1>Đăng nhập</h1>

@if (session('thong_bao'))
    <p style="color: green;">
        {{ session('thong_bao') }}
    </p>
@endif

@if ($errors->any())
    <ul style="color: red;">
        @foreach ($errors->all() as $loi)
            <li>{{ $loi }}</li>
        @endforeach
    </ul>
@endif

<form method="POST" action="{{ route('dang-nhap.xu-ly') }}">
    @csrf

    <p>
        <label>Email</label>
        <input type="email" name="email"
               value="{{ old('email') }}" required>
    </p>

    <p>
        <label>Mật khẩu</label>
        <input type="password" name="password" required>
    </p>

    <button type="submit">Đăng nhập</button>
</form>

<p>
    Chưa có tài khoản?
    <a href="{{ route('dang-ky') }}">Đăng ký</a>
</p>

<a href="/">Quay lại trang chủ</a>
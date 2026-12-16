<h1>Đăng ký tài khoản</h1>

@if ($errors->any())
    <ul style="color: red;">
        @foreach ($errors->all() as $loi)
            <li>{{ $loi }}</li>
        @endforeach
    </ul>
@endif

<form method="POST" action="{{ route('dang-ky.luu') }}">
    @csrf

    <p>
        <label>Họ và tên</label>
        <input type="text" name="name"
               value="{{ old('name') }}" required>
    </p>

    <p>
        <label>Email</label>
        <input type="email" name="email"
               value="{{ old('email') }}" required>
    </p>

    <p>
        <label>Mật khẩu</label>
        <input type="password" name="password" required>
    </p>

    <p>
        <label>Nhập lại mật khẩu</label>
        <input type="password" name="password_confirmation" required>
    </p>

    <button type="submit">Đăng ký</button>
</form>

<p>
    Đã có tài khoản?
    <a href="{{ route('login') }}">Đăng nhập</a>
</p>

<a href="/">Quay lại trang chủ</a>
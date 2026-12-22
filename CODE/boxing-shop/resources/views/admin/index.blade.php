<h1>Trang quản trị Boxing Shop</h1>

<p>Xin chào, {{ Auth::user()->name }}</p>
<p>
    <a href="{{ route('admin.san-pham.index') }}">
        Quản lý sản phẩm
    </a>
</p>
<p><a href="{{ route('admin.danh-muc.index') }}">Danh mục và hiển thị sản phẩm</a></p>
<p>
    <a href="{{ route('admin.don-hang.index') }}">
        Quản lý đơn hàng
    </a>
</p>
<p><a href="{{ route('admin.khach-hang.index') }}">Tra cứu khách hàng</a></p>
<p>
    <a href="{{ route('admin.thong-ke.index') }}">
        Thống kê doanh thu
    </a>
</p>
<p><a href="{{ route('admin.gia-thanh-vien.edit') }}">Giá thành viên</a></p>
<p><a href="{{ route('admin.ma-giam-gia.index') }}">Mã giảm giá</a></p>
<hr>

<h2>Thống kê tổng quan</h2>

<p>Tổng số mẫu sản phẩm: {{ $tongSanPham }}</p>

<p>Tổng số đơn hàng: {{ $tongDonHang }}</p>

<p>Tổng tài khoản khách hàng: {{ $tongKhachHang }}</p>

<p>
    Tổng tiền hàng chưa gồm phí giao hàng là
    <strong>{{ number_format($tongGiaTriDon, 0, ',', '.') }} đồng</strong>
</p>

<hr>

<a href="/">Quay lại cửa hàng</a>

<form method="POST" action="{{ route('dang-xuat') }}">
    @csrf
    <button type="submit">Đăng xuất</button>
</form>

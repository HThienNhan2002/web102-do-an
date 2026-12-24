<nav aria-label="Điều hướng quản trị">
    <a href="{{ route('admin.index') }}" aria-current="page">Tổng quan</a>
    <a href="{{ route('admin.don-hang.index') }}" aria-label="Quản lý đơn hàng">Đơn hàng</a>
    <a href="{{ route('admin.khach-hang.index') }}" aria-label="Tra cứu khách hàng">Khách hàng</a>
    <a href="{{ route('admin.san-pham.index') }}" aria-label="Quản lý sản phẩm">Sản phẩm</a>
    <a href="{{ route('admin.danh-muc.index') }}" aria-label="Danh mục và hiển thị sản phẩm">Danh mục</a>
    <a href="{{ route('admin.gia-thanh-vien.edit') }}">Giá thành viên</a>
    <a href="{{ route('admin.ma-giam-gia.index') }}">Mã giảm giá</a>
    <a href="{{ route('admin.thong-ke.index') }}" aria-label="Thống kê doanh thu">Doanh thu</a>
</nav>

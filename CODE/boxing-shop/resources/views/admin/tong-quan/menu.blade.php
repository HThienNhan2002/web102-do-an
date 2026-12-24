<nav id="menu-admin" aria-label="Điều hướng quản trị">
    <a href="{{ route('admin.index') }}" @if (request()->routeIs('admin.index')) aria-current="page" @endif>Tổng quan</a>
    <a href="{{ route('admin.don-hang.index') }}" aria-label="Quản lý đơn hàng" @if (request()->routeIs('admin.don-hang.*')) aria-current="page" @endif>Đơn hàng</a>
    <a href="{{ route('admin.khach-hang.index') }}" aria-label="Tra cứu khách hàng" @if (request()->routeIs('admin.khach-hang.*')) aria-current="page" @endif>Khách hàng</a>
    <a href="{{ route('admin.san-pham.index') }}" aria-label="Quản lý sản phẩm" @if (request()->routeIs('admin.san-pham.*')) aria-current="page" @endif>Sản phẩm</a>
    <a href="{{ route('admin.danh-muc.index') }}" aria-label="Danh mục và hiển thị sản phẩm" @if (request()->routeIs('admin.danh-muc.*')) aria-current="page" @endif>Danh mục</a>
    <a href="{{ route('admin.gia-thanh-vien.edit') }}" @if (request()->routeIs('admin.gia-thanh-vien.*')) aria-current="page" @endif>Giá thành viên</a>
    <a href="{{ route('admin.ma-giam-gia.index') }}" @if (request()->routeIs('admin.ma-giam-gia.*')) aria-current="page" @endif>Mã giảm giá</a>
    <a href="{{ route('admin.thong-ke.index') }}" aria-label="Thống kê doanh thu" @if (request()->routeIs('admin.thong-ke.*')) aria-current="page" @endif>Doanh thu</a>
</nav>

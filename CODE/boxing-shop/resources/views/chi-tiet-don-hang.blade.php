<h1>Chi tiết đơn hàng #{{ $donHang->id }}</h1>
<p>
    Trạng thái:
    <strong>
        {{ \App\Support\TrangThaiDonHang::ten($donHang->trang_thai) }}
    </strong>
</p>

<p>Người nhận: {{ $donHang->ho_ten }}</p>
<p>Số điện thoại: {{ $donHang->dien_thoai }}</p>
<p>Địa chỉ: {{ $donHang->dia_chi }}</p>

<hr>

@foreach ($donHang->chiTiet as $chiTiet)
    <h3>{{ $chiTiet->sanPham->ten }}</h3>

    <p>Số lượng: {{ $chiTiet->so_luong }} đôi</p>

    <p>Đơn giá:
        {{ number_format($chiTiet->don_gia, 0, ',', '.') }} đồng
    </p>

    <p>Thành tiền:
        {{ number_format($chiTiet->so_luong * $chiTiet->don_gia, 0, ',', '.') }} đồng
    </p>

    <hr>
@endforeach

<strong>
    Tổng tiền: {{ number_format($donHang->tong_tien, 0, ',', '.') }} đồng
</strong>

<p>
    <a href="{{ route('don-hang.lich-su') }}">
        Quay lại lịch sử đơn hàng
    </a>
</p>
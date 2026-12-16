<h1>Lịch sử đơn hàng</h1>

@forelse ($danhSachDonHang as $donHang)
    <article>
        <h2>Đơn hàng #{{ $donHang->id }}</h2>

        <p>Người nhận: {{ $donHang->ho_ten }}</p>

        <p>Ngày đặt:
            {{ $donHang->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
        </p>

        <p>Tổng tiền:
            {{ number_format($donHang->tong_tien, 0, ',', '.') }} đồng
        </p>
        <p>
            Trạng thái:
            <strong>
                {{ \App\Support\TrangThaiDonHang::ten($donHang->trang_thai) }}
            </strong>
        </p>

        <a href="{{ route('don-hang.chi-tiet', ['id' => $donHang->id]) }}">
            Xem chi tiết
        </a>

        <hr>
    </article>
@empty
    <p>Bạn chưa có đơn hàng nào.</p>
@endforelse

<a href="/">Quay lại trang chủ</a>
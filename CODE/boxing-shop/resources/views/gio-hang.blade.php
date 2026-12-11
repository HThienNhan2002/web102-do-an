<h1>Giỏ hàng</h1>
@if (session('thong_bao'))
    <p>{{ session('thong_bao') }}</p>
@endif
@error('so_luong')
    <p>{{ $message }}</p>
@enderror
@php
    $tongTien = 0;
@endphp

@forelse ($danhSachSanPham as $sanPham)
    @php
        $soLuong = $gioHang[$sanPham->id];
        $thanhTien = $sanPham->gia * $soLuong;
        $tongTien += $thanhTien;
    @endphp

    <p>
        {{ $sanPham->ten }} — {{ $soLuong }} đôi ×
        {{ number_format($sanPham->gia, 0, ',', '.') }} đồng =
        {{ number_format($thanhTien, 0, ',', '.') }} đồng
    </p>
    <form method="POST" action="{{ route('gio-hang.cap-nhat', ['id' => $sanPham->id]) }}">
        @csrf
        @method('PATCH')

        <label>
            Số đôi
            <input type="number" name="so_luong" value="{{ $soLuong }}"
                min="1" max="{{ $sanPham->tonkho }}" required>
        </label>
        <button type="submit">Cập nhật</button>
    </form>
    <form method="POST" action="{{ route('gio-hang.xoa', ['id' => $sanPham->id]) }}">
        @csrf
        @method('DELETE')
        <button type="submit">Xóa khỏi giỏ</button>
    </form>
@empty
    <p>Giỏ hàng trống.</p>
@endforelse
<p><strong>Tổng tiền: {{ number_format($tongTien, 0, ',', '.') }} đồng</strong></p>
@if ($danhSachSanPham->isNotEmpty())
    <p><a href="{{ route('dat-hang.xac-nhan') }}">Tiến hành đặt hàng</a></p>
@endif
<a href="/">Tiếp tục mua hàng</a>
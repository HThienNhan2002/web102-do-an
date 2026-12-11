<h1>Xác nhận đơn hàng</h1>

@php
    $tongTien = 0;
@endphp

@foreach ($danhSachSanPham as $sanPham)
    @php
        $soLuong = $gioHang[$sanPham->id];
        $thanhTien = $sanPham->gia * $soLuong;
        $tongTien += $thanhTien;
    @endphp

    <p>
        {{ $sanPham->ten }} — {{ $soLuong }} đôi —
        {{ number_format($thanhTien, 0, ',', '.') }} đồng
    </p>
@endforeach

<p><strong>Tổng tiền: {{ number_format($tongTien, 0, ',', '.') }} đồng</strong></p>
<h2>Thông tin người nhận</h2>

<form method="POST" action="{{ route('dat-hang.luu') }}">
    @csrf

    <p>
        <label>Họ tên
            <input name="ho_ten" value="{{ old('ho_ten') }}" maxlength="100">
        </label>
        @error('ho_ten') <span>{{ $message }}</span> @enderror
    </p>

    <p>
        <label>Số điện thoại
            <input type="tel" name="dien_thoai" value="{{ old('dien_thoai') }}">
        </label>
        @error('dien_thoai') <span>{{ $message }}</span> @enderror
    </p>

    <p>
        <label>Địa chỉ nhận hàng
            <input name="dia_chi" value="{{ old('dia_chi') }}" maxlength="255">
        </label>
        @error('dia_chi') <span>{{ $message }}</span> @enderror
    </p>

    <button type="submit">Đặt hàng</button>
</form>

@error('gio_hang')
    <p style="color: red;">{{ $message }}</p>
@enderror
<a href="{{ url('/gio-hang') }}">Quay lại chỉnh giỏ hàng</a>
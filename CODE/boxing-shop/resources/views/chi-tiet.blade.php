<h1>Chi tiết sản phẩm</h1>
<h2>{{ $sanPham['ten'] }}</h2>
@if ($sanPham->hinh_anh)
    <img src="{{ asset('storage/' . $sanPham->hinh_anh) }}"
         alt="{{ $sanPham->ten }}"
         width="300"
         style="object-fit: contain;">
@endif
<p>Giá: {{ number_format($sanPham['gia'], 0, ',', '.') }} đồng</p>
<p>Màu: {{ $sanPham['mau'] }}</p>

@if ($sanPham['tonkho'] > 0)
    <p>Còn {{ $sanPham['tonkho'] }} đôi trong kho</p>
    <form method="GET">
        <label for="so-luong">Số đôi muốn mua:</label>
        <input type="number" id="so-luong" name="so_luong"
           min="1" max="{{ $sanPham['tonkho'] }}"
           value="{{ old('so_luong', request('so_luong', 1)) }}" required>

        <button type="submit">Tính thành tiền</button>
        <button type="submit"
        formmethod="POST"
        formaction="{{ route('gio-hang.them', ['id' => $sanPham->id]) }}"
        name="_token"
        value="{{ csrf_token() }}">
            Thêm vào giỏ
        </button>
    </form>
    @error('so_luong')
        <p style="color: red;">{{ $message }}</p>
    @enderror
    @if (request()->has('so_luong'))
        @php
            $soLuong = filter_var(request('so_luong'), FILTER_VALIDATE_INT);
        @endphp

        @if ($soLuong !== false && $soLuong >= 1 && $soLuong <= $sanPham['tonkho'])
            <p>Thành tiền: {{ number_format($soLuong * $sanPham['gia'], 0, ',', '.') }} đồng</p>
            @if ($soLuong==$sanPham['tonkho'])
                <p>Bạn đã chọn hết số đôi trong kho</p>
            @else
                <p>Số lượng còn lại {{$sanPham['tonkho'] - $soLuong}} đôi </p>
            @endif
        @else
            <p>Vui lòng nhập số đôi từ 1 đến {{ $sanPham['tonkho'] }}.</p>
        @endif
    @endif
@else
    <p>Hết hàng</p>
@endif
<a href="/">← Quay lại danh sách sản phẩm</a>
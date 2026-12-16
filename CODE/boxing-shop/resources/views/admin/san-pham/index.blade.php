<h1>Quản lý sản phẩm</h1>

<a href="{{ route('admin.index') }}">Trang quản trị</a>

<p>
    <a href="{{ route('admin.san-pham.create') }}">
        + Thêm sản phẩm
    </a>
</p>

@if (session('thong_bao'))
    <p style="color: green;">
        {{ session('thong_bao') }}
    </p>
@endif

@if (session('loi'))
    <p style="color: red;">
        {{ session('loi') }}
    </p>
@endif

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>ID</th>
            <th>Hình ảnh</th>
            <th>Tên sản phẩm</th>
            <th>OZ</th>
            <th>Màu sắc</th>
            <th>Giá</th>
            <th>Tồn kho</th>
            <th>Thao tác</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($danhSachSanPham as $sanPham)
            <tr>
                <td>{{ $sanPham->id }}</td>
                <td>
                    @if ($sanPham->hinh_anh)
                        <img src="{{ asset('storage/' . $sanPham->hinh_anh) }}"
                            alt="{{ $sanPham->ten }}"
                            width="80"
                            height="80"
                            style="object-fit: contain;">
                    @else
                        Chưa có ảnh
                    @endif
                </td>
                <td>{{ $sanPham->ten }}</td>
                <td>{{ $sanPham->oz }}</td>
                <td>{{ $sanPham->mau }}</td>

                <td>
                    {{ number_format($sanPham->gia, 0, ',', '.') }} đ
                </td>

                <td>{{ $sanPham->tonkho }}</td>

                <td>
                    <a href="{{ route('admin.san-pham.edit', $sanPham) }}">
                        Sửa
                    </a>

                    <form method="POST"
                          action="{{ route('admin.san-pham.destroy', $sanPham) }}"
                          onsubmit="return confirm('Xác nhận xóa sản phẩm?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit">Xóa</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">Chưa có sản phẩm.</td>
            </tr>
        @endforelse
    </tbody>
</table>
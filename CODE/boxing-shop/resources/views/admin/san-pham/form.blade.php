<h1>
    {{ $sanPham->exists ? 'Sửa sản phẩm' : 'Thêm sản phẩm' }}
</h1>

@if ($errors->any())
    <ul style="color: red;">
        @foreach ($errors->all() as $loi)
            <li>{{ $loi }}</li>
        @endforeach
    </ul>
@endif

<form method="POST"
      enctype="multipart/form-data"
      action="{{ $sanPham->exists
          ? route('admin.san-pham.update', $sanPham)
          : route('admin.san-pham.store') }}">

    @csrf

    @if ($sanPham->exists)
        @method('PUT')
    @endif

    <p>
        <label>Tên sản phẩm</label>
        <input type="text" name="ten"
               value="{{ old('ten', $sanPham->ten) }}" required>
    </p>

    <p>
        <label>Kích thước OZ</label>
        <input type="number" name="oz" min="1"
               value="{{ old('oz', $sanPham->oz) }}" required>
    </p>

    <p>
        <label>Màu sắc</label>
        <input type="text" name="mau"
               value="{{ old('mau', $sanPham->mau) }}" required>
    </p>

    <p>
        <label>Giá bán</label>
        <input type="number" name="gia" min="1"
               value="{{ old('gia', $sanPham->gia) }}" required>
    </p>

    <p>
        <label>Tồn kho</label>
        <input type="number" name="tonkho" min="0"
               value="{{ old('tonkho', $sanPham->tonkho) }}" required>
    </p>
    <p>
        <label>Hình ảnh sản phẩm</label>

        <input type="file"
            name="hinh_anh"
            accept="image/jpeg,image/png,image/webp">
    </p>

    @if ($sanPham->hinh_anh)
        <p>Hình ảnh hiện tại</p>

        <img src="{{ asset('storage/' . $sanPham->hinh_anh) }}"
            alt="{{ $sanPham->ten }}"
            width="150">
    @endif
    <button type="submit">
        {{ $sanPham->exists ? 'Cập nhật' : 'Thêm sản phẩm' }}
    </button>
</form>

<a href="{{ route('admin.san-pham.index') }}">
    Quay lại danh sách
</a>
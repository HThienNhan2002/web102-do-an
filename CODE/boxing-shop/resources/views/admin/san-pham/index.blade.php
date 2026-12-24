@extends('admin.khung')
@section('tieu_de', 'Quản lý sản phẩm')

@push('css_admin')
    <link rel="stylesheet" href="{{ asset('boxing/admin-tra-cuu.css') }}">
    <link rel="stylesheet" href="{{ asset('boxing/admin-san-pham.css') }}">
@endpush

@section('noi_dung')
    <div class="tc sp-admin">
        <div class="tc-dau">
            <h1>Quản lý sản phẩm</h1>
            <a class="sp-them" href="{{ route('admin.san-pham.create') }}">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                Thêm sản phẩm
            </a>
        </div>

        <form class="tc-loc" role="search" method="GET" action="{{ route('admin.san-pham.index') }}">
            <div>
                <label for="tu-khoa">Tìm sản phẩm</label>
                <input type="search" id="tu-khoa" name="tu_khoa" maxlength="255" autocomplete="off"
                       value="{{ $tuKhoa }}" placeholder="Tên, màu, số oz hoặc danh mục">
            </div>
            <div>
                <label for="loc">Trạng thái bán</label>
                <select id="loc" name="loc">
                    <option value="">Tất cả trạng thái</option>
                    <option value="con" @selected($loc === 'con')>Còn hàng</option>
                    <option value="het" @selected($loc === 'het')>Hết hàng</option>
                    <option value="an" @selected($loc === 'an')>Tạm ẩn</option>
                </select>
            </div>
            <button type="submit"><svg aria-hidden="true"><use href="#i-tim"/></svg>Tìm mẫu</button>
            <a class="qt-xoa-loc" href="{{ route('admin.san-pham.index') }}">Xóa lọc</a>
        </form>

        <div class="tc-dem">
            <strong>{{ $danhSachSanPham->count() }} / {{ $tongSoMau }} mẫu găng</strong>
            <a href="{{ route('admin.danh-muc.index') }}">Quản lý danh mục →</a>
        </div>
        <div class="bang">
            <table class="danh-sach sp-danh-sach" aria-label="Danh sách sản phẩm">
                <thead>
                    <tr>
                        <th scope="col">Sản phẩm</th>
                        <th scope="col" class="so">Giá niêm yết</th>
                        <th scope="col" class="so">Tồn kho</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($danhSachSanPham as $sanPham)
                        <tr>
                            <td>
                                <div class="sp-mau">
                                    <div class="sp-anh">
                                        @if ($sanPham->hinh_anh)
                                            <img src="{{ asset('storage/'.$sanPham->hinh_anh) }}"
                                                 alt="" width="64" height="64" loading="lazy">
                                        @else
                                            <span>Chưa có ảnh</span>
                                        @endif
                                    </div>
                                    <div>
                                        <a class="sp-ten" href="{{ route('admin.san-pham.edit', $sanPham) }}">{{ $sanPham->ten }}</a>
                                        <div class="nho">#{{ $sanPham->id }} · {{ $sanPham->mau }} · {{ $sanPham->oz }} oz</div>
                                        <div class="nho">{{ $sanPham->ten_danh_muc ?? 'Chưa phân loại' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="so" data-nhan="Giá niêm yết"><strong>{{ number_format($sanPham->gia, 0, ',', '.') }} đ</strong></td>
                            <td class="so" data-nhan="Tồn kho">{{ $sanPham->tonkho }} đôi</td>
                            <td data-nhan="Trạng thái">
                                @if (!$sanPham->dang_ban)
                                    <span class="nhan sp-an">Tạm ẩn</span>
                                @elseif ($sanPham->tonkho > 0)
                                    <span class="nhan hoan_thanh">Còn hàng</span>
                                @else
                                    <span class="nhan da_huy">Hết hàng</span>
                                @endif
                            </td>
                            <td>
                                <div class="sp-thao-tac">
                                    <a href="{{ route('admin.san-pham.edit', $sanPham) }}" aria-label="Sửa {{ $sanPham->ten }}">Sửa</a>
                                    <a href="{{ route('admin.danh-muc.index') }}#mau-{{ $sanPham->id }}"
                                       aria-label="Hiển thị và danh mục của {{ $sanPham->ten }}">Hiển thị</a>
                                    @unless ($sanPham->da_co_don)
                                        <form method="POST" action="{{ route('admin.san-pham.destroy', $sanPham) }}"
                                              onsubmit="return confirm('Xác nhận xóa sản phẩm?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Xóa {{ $sanPham->ten }}">Xóa</button>
                                        </form>
                                    @endunless
                                </div>
                                @if ($sanPham->da_co_don)
                                    <small class="sp-khoa">Đã có đơn, chỉ có thể ẩn</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="tc-trong">
                                @if ($tongSoMau === 0)
                                    Chưa có sản phẩm. <a href="{{ route('admin.san-pham.create') }}">Thêm mẫu đầu tiên</a>
                                @else
                                    Không có mẫu phù hợp. <a href="{{ route('admin.san-pham.index') }}">Xóa bộ lọc</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="nho sp-huong-dan">Chọn <strong>Hiển thị</strong> để sửa mô tả, đổi danh mục hoặc tạm ẩn một mẫu. Các đơn cũ vẫn giữ giá lúc mua.</p>
    </div>
@endsection

@extends('admin.khung')
@section('tieu_de', $sanPham->exists ? 'Sửa sản phẩm' : 'Thêm sản phẩm')

@push('css_admin')
    <link rel="stylesheet" href="{{ asset('boxing/admin-san-pham.css') }}">
@endpush

@section('noi_dung')
    @php
        $loiSp = session('errors', $errors);
        $giaTriSp = static function (string $ten) use ($sanPham) {
            $giaTri = old($ten, $sanPham->getAttribute($ten));
            return is_scalar($giaTri) ? $giaTri : '';
        };
    @endphp
    <a class="qt-ve" href="{{ route('admin.san-pham.index') }}">← Quay lại danh sách</a>
    <div class="hang qt-dau">
        <h1>{{ $sanPham->exists ? 'Sửa sản phẩm' : 'Thêm sản phẩm' }}</h1>
        @if ($sanPham->exists)
            <a class="qt-phu" href="{{ route('admin.danh-muc.index') }}#mau-{{ $sanPham->id }}">Danh mục và hiển thị →</a>
        @endif
    </div>

    <form class="sp-form" method="POST" enctype="multipart/form-data"
          action="{{ $sanPham->exists ? route('admin.san-pham.update', $sanPham) : route('admin.san-pham.store') }}">
        @csrf
        @if ($sanPham->exists)
            @method('PUT')
        @endif

        <section aria-labelledby="thong-tin-sp">
            <h2 id="thong-tin-sp">Thông tin sản phẩm</h2>
            <div class="sp-truong">
                <div class="sp-rong">
                    <label for="ten">Tên sản phẩm</label>
                    <input id="ten" name="ten" type="text" maxlength="255" required
                           value="{{ $giaTriSp('ten') }}" placeholder="Găng tay boxing 12 oz"
                           @if ($loiSp->has('ten')) aria-invalid="true" aria-describedby="loi-ten" @endif>
                    @if ($loiSp->has('ten')) <p id="loi-ten" class="sp-loi">{{ $loiSp->first('ten') }}</p> @endif
                </div>
                <div>
                    <label for="oz">Trọng lượng (oz)</label>
                    <input id="oz" name="oz" type="number" min="1" step="1" inputmode="numeric" required
                           value="{{ $giaTriSp('oz') }}" placeholder="12"
                           @if ($loiSp->has('oz')) aria-invalid="true" aria-describedby="loi-oz" @endif>
                    @if ($loiSp->has('oz')) <p id="loi-oz" class="sp-loi">{{ $loiSp->first('oz') }}</p> @endif
                </div>
                <div>
                    <label for="mau">Màu sắc</label>
                    <input id="mau" name="mau" type="text" maxlength="100" required
                           value="{{ $giaTriSp('mau') }}" placeholder="Trắng"
                           @if ($loiSp->has('mau')) aria-invalid="true" aria-describedby="loi-mau" @endif>
                    @if ($loiSp->has('mau')) <p id="loi-mau" class="sp-loi">{{ $loiSp->first('mau') }}</p> @endif
                </div>
                <div>
                    <label for="gia">Giá bán (đ/đôi)</label>
                    <input id="gia" name="gia" type="number" min="1" step="1" inputmode="numeric" required
                           value="{{ $giaTriSp('gia') }}" placeholder="450000"
                           @if ($loiSp->has('gia')) aria-invalid="true" aria-describedby="loi-gia" @endif>
                    @if ($loiSp->has('gia')) <p id="loi-gia" class="sp-loi">{{ $loiSp->first('gia') }}</p> @endif
                </div>
                <div>
                    <label for="tonkho">Tồn kho (đôi)</label>
                    <input id="tonkho" name="tonkho" type="number" min="0" step="1" inputmode="numeric" required
                           value="{{ $giaTriSp('tonkho') }}" placeholder="0"
                           @if ($loiSp->has('tonkho')) aria-invalid="true" aria-describedby="loi-tonkho" @endif>
                    @if ($loiSp->has('tonkho')) <p id="loi-tonkho" class="sp-loi">{{ $loiSp->first('tonkho') }}</p> @endif
                </div>
            </div>
            <p class="nho sp-goi-y">Mỗi số oz chỉ dùng cho một mẫu găng. Nhập giá bằng chữ số, ví dụ 450000.</p>
        </section>

        <section class="sp-hinh" aria-labelledby="tieu-de-anh">
            <h2 id="tieu-de-anh">Hình ảnh sản phẩm</h2>
            <div class="sp-khung-anh">
                <img id="anh-xem" width="240" height="180" alt="Ảnh xem trước của sản phẩm"
                     @if ($sanPham->hinh_anh) src="{{ asset('storage/'.$sanPham->hinh_anh) }}" @else hidden @endif>
                <span id="anh-trong" class="nho" @if ($sanPham->hinh_anh) hidden @endif>Chưa có ảnh</span>
            </div>
            <label for="hinh-anh">{{ $sanPham->hinh_anh ? 'Thay ảnh' : 'Chọn ảnh sản phẩm' }}</label>
            <input id="hinh-anh" type="file" name="hinh_anh" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="goi-y-anh loi-anh" @if ($loiSp->has('hinh_anh')) aria-invalid="true" @endif>
            <p class="nho" id="goi-y-anh">JPG, PNG hoặc WebP, tối đa 2 MB. @if ($sanPham->hinh_anh)Để trống để giữ ảnh hiện tại.@endif</p>
            <p class="sp-loi" id="loi-anh" role="alert">{{ $loiSp->first('hinh_anh') }}</p>
            <button type="button" id="bo-anh" class="sp-bo-anh" hidden>Bỏ ảnh vừa chọn</button>
        </section>
        <div class="sp-luu">
            <a href="{{ route('admin.san-pham.index') }}">Hủy</a>
            <button type="submit">{{ $sanPham->exists ? 'Cập nhật' : 'Thêm sản phẩm' }}</button>
        </div>
    </form>
@endsection

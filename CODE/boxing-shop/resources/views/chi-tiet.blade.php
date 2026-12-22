@extends('cua-hang.khung')
@section('tieu_de'){{ $sanPham->ten }}@endsection

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/danh-muc.css') }}">
    @php
        $gioHienTai = (array) session('gio_hang', []);
        $daCo = (int) ($gioHienTai[$sanPham->id] ?? 0);
        $conThem = max(0, (int) $sanPham->tonkho - $daCo);
        $soDoi = filter_var(old('so_luong', request('so_luong', 1)), FILTER_VALIDATE_INT);
        $soLuongSai = $soDoi === false || $soDoi < 1 || $soDoi > $conThem;
        if ($soLuongSai) {
            $soDoi = 1;
        }
    @endphp

    <div class="khung mh">
        @include('cua-hang.dau-mua-hang', ['tenMau' => $sanPham->ten])

        <article class="mh-chi-tiet">
            <div class="hinh mh-anh-lon">
                @if ($sanPham->hinh_anh)
                    <img src="{{ asset('storage/'.$sanPham->hinh_anh) }}" alt="{{ $sanPham->ten }}" fetchpriority="high">
                @else
                    <span class="chua-co-anh">Chưa có ảnh</span>
                @endif
            </div>

            <div class="mh-thong-tin">
                @if ($sanPham->ten_danh_muc)
                    <a class="dm-ve-nhom" href="{{ url('/') }}?danh_muc={{ $sanPham->danh_muc_id }}#san-pham">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 12H4m7-7-7 7 7 7"/>
                        </svg>
                        {{ $sanPham->ten_danh_muc }}
                    </a>
                @else
                    <p class="chu-nho">Chi tiết sản phẩm</p>
                @endif
                <h1>{{ $sanPham->ten }}</h1>
                <div class="mh-gia">
                    <strong>{{ number_format($donGia, 0, ',', '.') }} đ</strong>
                    <span>/ đôi</span>
                    @if ($donGia < $sanPham->gia)
                        <del><span class="an">Giá niêm yết </span>{{ number_format($sanPham->gia, 0, ',', '.') }} đ</del>
                    @endif
                </div>
                @include('cua-hang.nhan-gia')
                <dl class="mh-thuoc-tinh">
                    <div><dt>Màu sắc</dt><dd>{{ $sanPham->mau }}</dd></div>
                    <div><dt>Trọng lượng</dt><dd>{{ $sanPham->oz }} oz</dd></div>
                    <div>
                        <dt>Tình trạng</dt>
                        <dd>
                            @if ($sanPham->tonkho > 0)
                                <span class="ton">Còn {{ $sanPham->tonkho }} đôi</span>
                            @else
                                <span class="tam-het">Hết hàng</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="dm-mo-ta">
                    <h2>Mô tả sản phẩm</h2>
                    @if (filled($sanPham->mo_ta))
                        <p>{{ $sanPham->mo_ta }}</p>
                    @else
                        <p>Mỗi đôi gồm hai găng tay boxing màu {{ mb_strtolower($sanPham->mau) }}, trọng lượng {{ $sanPham->oz }} oz.</p>
                    @endif
                </div>

                @if ($daCo > 0)
                    <p class="mh-goi-y">Trong giỏ đã có {{ $daCo }} đôi mẫu này.</p>
                @endif
                @if ($conThem > 0)
                    @if ($soLuongSai && !$errors->any())
                        <p class="loi" role="alert">Chọn từ 1 đến {{ $conThem }} đôi. Số lượng đã đặt lại về 1.</p>
                    @endif
                    <form method="GET" action="{{ url()->current() }}" data-tinh-tien data-don-gia="{{ $donGia }}">
                        <div class="mh-hang">
                            <label for="so-luong-{{ $sanPham->id }}">Số đôi muốn mua</label>
                            @include('cua-hang.so-luong', ['giaTri' => $soDoi, 'toiDa' => $conThem])
                        </div>
                        <div class="mh-hang mh-thanh-tien">
                            <span>Thành tiền</span>
                            <output for="so-luong-{{ $sanPham->id }}" aria-live="polite" data-thanh-tien>{{ number_format($donGia * $soDoi, 0, ',', '.') }} đ</output>
                        </div>
                        <button type="submit" class="nut nut-den mh-tinh" data-nut-tinh>Tính thành tiền</button>
                        {{-- Chỉ nút POST gửi mã CSRF. Nút tính tiền dùng GET. --}}
                        <button type="submit" class="nut nut-do mh-them" formmethod="POST"
                                formaction="{{ route('gio-hang.them', ['id' => $sanPham->id]) }}"
                                name="_token" value="{{ csrf_token() }}" data-them-gio>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 7h16l1 14H3L4 7Z"/><path d="M8.5 9V6a3.5 3.5 0 0 1 7 0v3M9 14.5h6m-3-3v6"/>
                            </svg>
                            Thêm vào giỏ
                        </button>
                    </form>
                @else
                    <p class="mh-het">
                        @if ($sanPham->tonkho < 1)
                            Mẫu này đã hết hàng. Bạn có thể chọn mẫu khác.
                        @elseif ($daCo > $sanPham->tonkho)
                            Số đôi trong giỏ vượt tồn kho. Hãy giảm số lượng trong giỏ hàng.
                        @else
                            Bạn đã thêm hết số đôi còn trong kho.
                        @endif
                    </p>
                @endif

                <div class="mh-lien-ket">
                    <a href="{{ url('/') }}#san-pham">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                        Xem mẫu khác
                    </a>
                    <a href="{{ url('/gio-hang') }}">Xem giỏ hàng
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </article>
    </div>
@endsection

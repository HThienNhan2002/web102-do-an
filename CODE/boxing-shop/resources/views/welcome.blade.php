@extends('cua-hang.khung')
@section('tieu_de', 'Găng tay boxing')

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/danh-muc.css') }}">
    @php
        // Giữ tên biến và tham số GET mà SanPhamController đã dùng.
        $cacMau = collect($danhSachSanPham ?? []);
        $tuKhoa = is_string(request('tu_khoa')) ? request('tu_khoa') : '';
        $giaTu = is_numeric(request('gia_tu')) ? request('gia_tu') : '';
        $giaDen = is_numeric(request('gia_den')) ? request('gia_den') : '';
        $conHang = request()->boolean('con_hang');
        $saiGia = $giaTu !== '' && $giaDen !== '' && $giaTu > $giaDen;
        $loiLoc = $errors->first() ?: ($thongBao ?? null);
        if ($saiGia) {
            $loiLoc = 'Giá từ không được lớn hơn giá đến.';
        }
    @endphp

    <section class="bia" aria-labelledby="loi-chao">
        <div class="khung">
            <p class="chu-nho">Găng tay boxing</p>
            <h1 id="loi-chao">Sẵn sàng<br><span>lên đài.</span></h1>
            <a class="nut nut-do" href="#san-pham">Chọn găng tay
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v17m-7-7 7 7 7-7"/></svg>
            </a>
        </div>
    </section>

    <section id="san-pham" class="khung danh-muc" aria-labelledby="ten-danh-muc">
        <div class="dau-muc">
            <h2 id="ten-danh-muc">Găng tay boxing</h2>
            <label class="sap-xep" hidden>
                <span class="an">Sắp xếp sản phẩm</span>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M8 4v16m-4-4 4 4 4-4m4 4V4m-4 4 4-4 4 4"/>
                </svg>
                <select id="sap-xep">
                    <option value="mac-dinh">Mặc định</option>
                    <option value="tang">Giá tăng dần</option>
                    <option value="giam">Giá giảm dần</option>
                    <option value="oz">OZ tăng dần</option>
                </select>
            </label>
        </div>

        <form id="bo-loc" class="bo-loc" method="GET" action="{{ url('/') }}#san-pham" role="search">
            @if ($danhMucs->isNotEmpty())
                <fieldset class="dm-loc">
                    <legend class="an">Danh mục găng tay</legend>
                    <div class="dm-lua-chon">
                        <label>
                            <input type="radio" name="danh_muc" value="" @checked($dangChon === null)>
                            <span>Tất cả</span>
                        </label>
                        @foreach ($danhMucs as $ma => $ten)
                            <label>
                                <input type="radio" name="danh_muc" value="{{ $ma }}" @checked($dangChon === (int) $ma)>
                                <span>{{ $ten }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <label class="o-tim">
                <span class="an">Tìm theo tên sản phẩm</span>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/>
                </svg>
                <input name="tu_khoa" type="search" placeholder="Tìm tên hoặc số oz" value="{{ $tuKhoa }}">
            </label>
            <div class="khoang-gia">
                <label>
                    <span class="an">Giá từ, đồng</span>
                    <input name="gia_tu" type="number" value="{{ $giaTu }}" min="0" step="1" inputmode="numeric" placeholder="Giá từ">
                    <span aria-hidden="true">đ</span>
                </label>
                <span aria-hidden="true">–</span>
                <label>
                    <span class="an">Giá đến, đồng</span>
                    <input name="gia_den" type="number" value="{{ $giaDen }}" min="0" step="1" inputmode="numeric" placeholder="Giá đến">
                    <span aria-hidden="true">đ</span>
                </label>
            </div>
            <label class="con-hang">
                <input type="checkbox" name="con_hang" value="1" @checked($conHang)> Chỉ còn hàng
            </label>
            <button type="submit" class="nut nut-den">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 7h4m4 0h10M3 17h10m4 0h4"/>
                    <circle cx="9" cy="7" r="2.2"/><circle cx="15" cy="17" r="2.2"/>
                </svg>
                Lọc sản phẩm
            </button>
            <a class="xoa-loc" href="{{ url('/') }}#san-pham" data-xoa-loc>Xóa lọc</a>
        </form>

        <p class="loi" id="loi-tim" role="alert" hidden></p>
        <p class="tien-do" id="tien-do" role="status" aria-live="polite"></p>

        <div id="ket-qua" aria-busy="false">
            @if ($loiLoc)
                <p role="alert" class="loi" data-loi-loc>{{ $loiLoc }}</p>
            @endif
            @if (!$loiLoc)
                @include('cua-hang.danh-sach', ['gioHienTai' => (array) session('gio_hang', [])])
            @endif
        </div>
    </section>
@endsection

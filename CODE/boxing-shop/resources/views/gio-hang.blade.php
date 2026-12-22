@extends('cua-hang.khung')
@section('tieu_de', $donVuaDat ? 'Đặt hàng thành công' : 'Giỏ hàng')

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/ma-giam-gia.css') }}">
    <script src="{{ asset('boxing/ma-giam-gia.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('boxing/thanh-toan.css') }}">
    @php
        $cacMau = collect($danhSachSanPham);
        $soDoiTheoMau = $gioHang ?? (array) session('gio_hang', []);
        $tongDoi = $tinhTien['tongDoi'];
        $tongTien = $tinhTien['tongTien'];
        $duHang = $cacMau->count() === count($soDoiTheoMau);
    @endphp
    <div class="khung mh">
        @include('cua-hang.dau-mua-hang')
        @if (!$donVuaDat)
            <h1>Giỏ hàng</h1>
        @endif

        @if ($donVuaDat)
            @include('cua-hang.xac-nhan-don')
        @elseif ($cacMau->isEmpty())
            <section class="mh-gio-trong">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 7h16l1 14H3L4 7Z"/><path d="M8.5 9V6a3.5 3.5 0 0 1 7 0v3"/>
                </svg>
                <h2>Giỏ hàng trống</h2>
                <p>Chọn một mẫu găng tay để bắt đầu.</p>
                <a class="nut nut-do" href="{{ url('/') }}#san-pham">Chọn găng tay
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                </a>
            </section>
        @else
            <div class="mh-gio" data-gio>
                <section class="mh-cac-mau" aria-label="Sản phẩm trong giỏ">
                    @foreach ($cacMau as $sanPham)
                        @php
                            $soDoi = (int) ($soDoiTheoMau[$sanPham->id] ?? 0);
                            $donGia = $tinhTien['donGia'][$sanPham->id];
                            $thanhTien = $donGia * $soDoi;
                            $dangBan = (bool) $sanPham->dang_ban;
                            $conDu = $dangBan && $soDoi > 0 && $soDoi <= $sanPham->tonkho;
                            $duHang = $duHang && $conDu;
                            $chiTiet = url('/gang-tay-'.$sanPham->oz.'-oz');
                        @endphp
                        <article class="mh-dong" data-dong>
                            <a class="hinh mh-anh-nho" @if ($dangBan) href="{{ $chiTiet }}" aria-label="Xem {{ $sanPham->ten }}" @endif>
                                @if ($sanPham->hinh_anh)
                                    <img src="{{ asset('storage/'.$sanPham->hinh_anh) }}" alt="{{ $sanPham->ten }}">
                                @else
                                    <span class="chua-co-anh">Chưa có ảnh</span>
                                @endif
                            </a>
                            <div class="mh-mau">
                                <h2>
                                    @if ($dangBan)
                                        <a href="{{ $chiTiet }}">{{ $sanPham->ten }}</a>
                                    @else
                                        {{ $sanPham->ten }}
                                    @endif
                                </h2>
                                <p>{{ $sanPham->mau }} <span aria-hidden="true">·</span> {{ $sanPham->oz }} oz</p>
                                <p>{{ number_format($donGia, 0, ',', '.') }} đ / đôi
                                    @if ($donGia < $sanPham->gia)
                                        <del>{{ number_format($sanPham->gia, 0, ',', '.') }} đ</del>
                                    @endif
                                </p>
                                @if (!$dangBan)
                                    <p class="mh-canh-bao">Mẫu này tạm ngừng bán. Hãy xóa mẫu này để tiếp tục.</p>
                                @elseif ($sanPham->tonkho < 1)
                                    <p class="mh-canh-bao">Hết hàng. Hãy xóa mẫu này để tiếp tục.</p>
                                @elseif (!$conDu)
                                    <p class="mh-canh-bao">Chỉ còn {{ $sanPham->tonkho }} đôi. Hãy cập nhật số lượng.</p>
                                @endif
                            </div>
                            <div class="mh-tien-dong">
                                <span class="an">Thành tiền</span>
                                <strong>{{ number_format($thanhTien, 0, ',', '.') }} đ</strong>
                                <span>{{ $soDoi }} đôi</span>
                            </div>
                            @if ($dangBan && $sanPham->tonkho > 0)
                                <form method="POST" action="{{ route('gio-hang.cap-nhat', ['id' => $sanPham->id]) }}"
                                      class="mh-sua" data-sua>
                                    @csrf
                                    @method('PATCH')
                                    @include('cua-hang.so-luong', ['giaTri' => $soDoi, 'toiDa' => $sanPham->tonkho])
                                    <button class="mh-nut-sua" type="submit" aria-label="Cập nhật số đôi {{ $sanPham->ten }}">Cập nhật</button>
                                    <div class="mh-hoan" data-hoan hidden>
                                        <span>Số đôi chưa lưu.</span>
                                        <button type="button">Hoàn tác</button>
                                    </div>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('gio-hang.xoa', ['id' => $sanPham->id]) }}" class="mh-xoa">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Xóa {{ $sanPham->ten }} khỏi giỏ">
                                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M3 6h18M9 6V3h6v3m-10 0 1 15h12l1-15M10 10v7m4-7v7"/>
                                    </svg>Xóa
                                </button>
                            </form>
                        </article>
                    @endforeach
                </section>

                <aside class="mh-tom-tat">
                    <h2>Tóm tắt giỏ hàng</h2>
                    @include('cua-hang.nhan-gia')
                    @if (!auth()->user()?->is_admin || $tinhTien['maGiamGia'] !== null)
                        <form method="POST" action="{{ route('ma-giam-gia.ap-dung') }}">
                            @csrf
                            @include('cua-hang.ma-giam-gia', ['trangMa' => 'gio-hang'])
                        </form>
                    @endif
                    <dl>
                        <div class="mh-hang"><dt>Số mẫu</dt><dd>{{ $cacMau->count() }}</dd></div>
                        <div class="mh-hang"><dt>Số lượng</dt><dd>{{ $tongDoi }} đôi</dd></div>
                        @if ($bangGia->phanTram > 0)
                            <div class="mh-hang"><dt>Giá niêm yết</dt><dd>{{ number_format($tinhTien['giaGoc'], 0, ',', '.') }} đ</dd></div>
                            <div class="mh-hang tv-giam"><dt>Giảm thành viên ({{ $bangGia->phanTram }}%)</dt><dd>−{{ number_format($tinhTien['giam'], 0, ',', '.') }} đ</dd></div>
                        @endif
                        @if ($tinhTien['giamTheoMa'] > 0)
                            <div class="mh-hang"><dt>Tạm tính</dt><dd>{{ number_format($tinhTien['tamTinh'], 0, ',', '.') }} đ</dd></div>
                            <div class="mh-hang tv-giam"><dt>Mã {{ $tinhTien['maGiamGia'] }}</dt><dd>−{{ number_format($tinhTien['giamTheoMa'], 0, ',', '.') }} đ</dd></div>
                        @endif
                        <div class="mh-hang"><dt>Tiền hàng</dt><dd>{{ number_format($tongTien, 0, ',', '.') }} đ</dd></div>
                        <div class="mh-hang"><dt>Phí giao hàng</dt><dd>{{ number_format($tinhTien['phiGiaoHang'], 0, ',', '.') }} đ</dd></div>
                        <div class="mh-hang mh-tong"><dt>Tổng thanh toán</dt><dd>{{ number_format($tinhTien['canTra'], 0, ',', '.') }} đ</dd></div>
                    </dl>
                    <p role="status" class="mh-nhac" data-chua-luu hidden>Chọn “Cập nhật” ở mẫu vừa sửa để lưu số đôi và tính lại tổng tiền.</p>
                    @if ($tinhTien['loiMa'])
                        <p role="alert" class="mh-canh-bao">Điều chỉnh giỏ hoặc bỏ mã để tiếp tục.</p>
                    @elseif ($duHang)
                        <a class="nut nut-do" href="{{ url('/dat-hang') }}" data-dat-hang>
                            Tiến hành đặt hàng
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                        </a>
                    @else
                        <p class="mh-canh-bao" role="alert">Kiểm tra các mẫu có cảnh báo trước khi đặt.</p>
                    @endif
                    <a href="{{ url('/') }}#san-pham" class="mh-mua-tiep">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                        Tiếp tục mua hàng
                    </a>
                </aside>
            </div>
        @endif
    </div>
@endsection

@extends('cua-hang.khung')
@section('tieu_de', 'Xác nhận đặt hàng')

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/ma-giam-gia.css') }}">
    <script src="{{ asset('boxing/ma-giam-gia.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('boxing/don-hang.css') }}">
    <link rel="stylesheet" href="{{ asset('boxing/thanh-toan.css') }}">
    @php
        $cacMau = collect($danhSachSanPham);
        $soDoiTheoMau = $gioHang ?? (array) session('gio_hang', []);
        $tongDoi = $tinhTien['tongDoi'];
        $tongTien = $tinhTien['tongTien'];
        $duHang = $cacMau->isNotEmpty() && $cacMau->count() === count($soDoiTheoMau);
        // Khi phải sửa lỗi, giữ dữ liệu vừa nhập cho đơn này trước khi dùng hồ sơ.
        $hoSo = auth()->user();
        $ten = old('ho_ten', $hoSo?->name ?? '');
        $dienThoai = old('dien_thoai', $hoSo?->dien_thoai ?? '');
        $diaChi = old('dia_chi', $hoSo?->dia_chi ?? '');

        // Chỉ kiểm tra lại số đã gửi. Lần đầu mở trang, ô trống chưa phải là lỗi.
        $mauDienThoai = '[0-9]{10}';
        $daGuiSo = !session('vua_sua_ma') && array_key_exists('dien_thoai', session()->getOldInput());
        $loiDienThoai = $errors->has('dien_thoai')
            || ($daGuiSo && (!is_string($dienThoai)
                || preg_match('/\A'.$mauDienThoai.'\z/', $dienThoai) !== 1));
    @endphp
    <div class="khung dh">
        <nav class="dh-duong-dan" aria-label="Vị trí hiện tại">
            <a href="{{ url('/') }}">Trang chủ</a>
            <a href="{{ url('/gio-hang') }}">Giỏ hàng</a>
            <span aria-current="page">Đặt hàng</span>
        </nav>
        <h1>Xác nhận đặt hàng</h1>

        @if ($errors->has('gio_hang') || session('loi'))
            <p class="loi" role="alert">{{ $errors->first('gio_hang') ?: session('loi') }}</p>
        @elseif ($errors->hasAny(['thanh_toan', 'phuong_thuc', 'ket_qua_mo_phong']))
            <p class="loi" role="alert">
                {{ $errors->first('thanh_toan') ?: ($errors->first('phuong_thuc') ?: $errors->first('ket_qua_mo_phong')) }}
                <a href="#thanh-toan"><u>Xem phương thức thanh toán</u></a>
            </p>
        @elseif ($errors->any() || $loiDienThoai)
            <p class="loi" role="alert">Kiểm tra lại thông tin người nhận bên dưới.</p>
        @endif

        <form method="POST" action="{{ url('/dat-hang') }}" class="dh-luoi">
            @csrf
            <input type="hidden" name="bao_gia" value="{{ $tinhTien['baoGia'] }}">
            <section aria-labelledby="nguoi-nhan">
                <h2 id="nguoi-nhan">Thông tin người nhận</h2>
                @if ($hoSo)
                    <p class="dh-phu">Bạn có thể sửa người nhận cho riêng đơn này. Hồ sơ của bạn vẫn giữ nguyên.</p>
                @endif
                <div class="dh-truong">
                    <label for="ho-ten">Họ và tên</label>
                    <input id="ho-ten" name="ho_ten" type="text" autocomplete="shipping name"
                           value="{{ is_string($ten) ? $ten : '' }}" maxlength="100" required
                           @error('ho_ten') aria-invalid="true" aria-describedby="loi-ten" @enderror>
                    @error('ho_ten')
                        <p id="loi-ten" class="dh-loi">Nhập họ tên người nhận, tối đa 100 ký tự.</p>
                    @enderror
                </div>
                <div class="dh-truong">
                    <label for="dien-thoai">Số điện thoại</label>
                    <input id="dien-thoai" name="dien_thoai" type="tel" inputmode="numeric"
                           autocomplete="shipping tel-national" pattern="{{ $mauDienThoai }}" required
                           title="Nhập 10 chữ số liên tiếp" aria-describedby="goi-y-so"
                           value="{{ is_string($dienThoai) ? $dienThoai : '' }}"
                           @if ($loiDienThoai) aria-invalid="true" @endif>
                    <p id="goi-y-so" class="{{ $loiDienThoai ? 'dh-loi' : 'dh-phu' }}">
                        {{ $loiDienThoai ? 'Số điện thoại phải gồm đúng 10 chữ số.' : 'Nhập 10 chữ số liền nhau, không có khoảng trắng.' }}
                    </p>
                </div>
                <div class="dh-truong">
                    <label for="dia-chi">Địa chỉ nhận hàng</label>
                    <textarea id="dia-chi" name="dia_chi" autocomplete="shipping street-address"
                              rows="3" maxlength="255" required
                              placeholder="Số nhà, đường hoặc ấp, phường/xã, tỉnh/thành phố"
                              @error('dia_chi') aria-invalid="true" aria-describedby="loi-dia-chi" @enderror>{{ is_string($diaChi) ? $diaChi : '' }}</textarea>
                    @error('dia_chi')
                        <p id="loi-dia-chi" class="dh-loi">Nhập địa chỉ người nhận, tối đa 255 ký tự.</p>
                    @enderror
                </div>
                @include('cua-hang.phuong-thuc-thanh-toan')
            </section>

            <section class="dh-hop" aria-labelledby="don-cua-ban">
                <div class="dh-hang">
                    <h2 id="don-cua-ban">Đơn hàng của bạn</h2>
                    <a class="dh-sua" href="{{ url('/gio-hang') }}">Sửa giỏ</a>
                </div>
                @include('cua-hang.nhan-gia')
                @foreach ($cacMau as $sp)
                    @php
                        $soDoi = (int) ($soDoiTheoMau[$sp->id] ?? 0);
                        $canhBao = null;
                        if (!$sp->dang_ban) {
                            $canhBao = 'Mẫu này tạm ngừng bán. Hãy xóa mẫu này khỏi giỏ.';
                        } elseif ($sp->tonkho < 1) {
                            $canhBao = 'Mẫu này đã hết hàng.';
                        } elseif ($soDoi < 1 || $soDoi > $sp->tonkho) {
                            $canhBao = 'Chọn từ 1 đến '.$sp->tonkho.' đôi.';
                        }
                        $duHang = $duHang && $canhBao === null;
                    @endphp
                    @include('cua-hang.dong-don-hang', [
                        'mau' => $sp, 'maMau' => $sp->id, 'soDoi' => $soDoi,
                        'donGia' => $tinhTien['donGia'][$sp->id], 'canhBao' => $canhBao,
                    ])
                @endforeach
                @include('cua-hang.ma-giam-gia', ['trangMa' => 'dat-hang'])
                @if ($duHang)
                    @include('cua-hang.tiet-kiem', [
                        'giaGoc' => $tinhTien['giaGoc'], 'giam' => $tinhTien['giam'], 'phanTram' => $bangGia->phanTram,
                    ])
                    @include('cua-hang.giam-theo-ma', [
                        'tamTinh' => $tinhTien['tamTinh'], 'tenMa' => $tinhTien['maGiamGia'], 'soTienMa' => $tinhTien['giamTheoMa'],
                    ])
                    @include('cua-hang.tong-thanh-toan', [
                        'tienHang' => $tongTien, 'phiGiaoHang' => $tinhTien['phiGiaoHang'],
                        'tongThanhToan' => $tinhTien['canTra'],
                    ])
                    @if ($tinhTien['loiMa'])
                        <p class="loi" role="alert">Bỏ mã hoặc sửa giỏ trước khi xác nhận đơn.</p>
                    @else
                        <button type="submit" class="nut nut-do dh-gui">
                            Xác nhận đặt hàng
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                        </button>
                    @endif
                @else
                    <p class="loi" role="alert">Giỏ hàng có thay đổi. Hãy kiểm tra lại sản phẩm và số đôi trước khi đặt.</p>
                @endif
                <a class="dh-quay-lai" href="{{ url('/gio-hang') }}">← Quay lại giỏ hàng</a>
            </section>
        </form>
    </div>
@endsection

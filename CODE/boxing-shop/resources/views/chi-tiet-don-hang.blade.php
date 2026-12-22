@extends('cua-hang.khung')
@section('tieu_de', 'Chi tiết đơn hàng #'.$donHang->id)

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/don-hang.css') }}">
    <link rel="stylesheet" href="{{ asset('boxing/thanh-toan.css') }}">
    @php
        $trangThai = $donHang->trang_thai;
        $cacBuoc = ['cho_xac_nhan', 'da_xac_nhan', 'dang_giao', 'hoan_thanh'];
        $hienTai = array_search($trangThai, $cacBuoc, true);
        $tongDoi = $donHang->chiTiet->sum('so_luong');
        $ngayDat = $donHang->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
    @endphp
    <div class="khung dh">
        <nav class="dh-duong-dan" aria-label="Vị trí hiện tại">
            <a href="{{ url('/') }}">Trang chủ</a>
            <a href="{{ url('/lich-su-don-hang') }}">Đơn hàng</a>
            <span aria-current="page">#{{ $donHang->id }}</span>
        </nav>

        <div class="dh-hang dh-tieu-de">
            <h1>Đơn hàng #{{ $donHang->id }}</h1>
            @include('cua-hang.nhan-don-hang', ['maTrangThai' => $trangThai])
        </div>
        @if ($ngayDat)
            <p class="dh-phu dh-ngay-dat">Đặt lúc {{ $ngayDat }} (giờ Việt Nam)</p>
        @endif

        @if ($hienTai !== false)
            <ol class="dh-tien-do" aria-label="Tiến độ đơn hàng">
                @foreach ($cacBuoc as $i => $ma)
                    <li class="{{ $i <= $hienTai ? 'dh-da-den' : '' }}" @if ($i === $hienTai) aria-current="step" @endif>
                        <span class="dh-moc" aria-hidden="true">
                            @if ($i < $hienTai || $trangThai === 'hoan_thanh')
                                <svg class="icon" viewBox="0 0 24 24"><path d="m5 12 5 5L20 7"/></svg>
                            @else
                                {{ $i + 1 }}
                            @endif
                        </span>
                        {{ \App\Support\TrangThaiDonHang::ten($ma) }}
                    </li>
                @endforeach
            </ol>
        @elseif ($trangThai === 'da_huy')
            <p class="dh-da-huy">Đơn hàng này đã bị hủy.</p>
        @endif

        <div class="dh-luoi dh-chi-tiet">
            <section aria-labelledby="san-pham-trong-don">
                <h2 id="san-pham-trong-don">Sản phẩm đã đặt</h2>
                @forelse ($donHang->chiTiet as $dong)
                    @include('cua-hang.dong-don-hang', [
                        'mau' => $dong->sanPham, 'maMau' => $dong->san_pham_id,
                        'soDoi' => $dong->so_luong, 'donGia' => $dong->don_gia,
                        'canhBao' => null,
                    ])
                @empty
                    <p class="dh-phu">Đơn này chưa có sản phẩm.</p>
                @endforelse
                @include('cua-hang.tiet-kiem', [
                    'giaGoc' => $donHang->tong_tien + $donHang->giam_thanh_vien + $donHang->giam_theo_ma,
                    'giam' => $donHang->giam_thanh_vien, 'phanTram' => $donHang->phan_tram_thanh_vien,
                ])
                @include('cua-hang.giam-theo-ma', [
                    'tamTinh' => $donHang->tong_tien + $donHang->giam_theo_ma,
                    'tenMa' => $donHang->ma_giam_gia, 'soTienMa' => $donHang->giam_theo_ma,
                ])
                @include('cua-hang.tong-thanh-toan', [
                    'tienHang' => $donHang->tong_tien, 'phiGiaoHang' => $donHang->phi_giao_hang,
                    'tongThanhToan' => \App\Support\ThanhToan::tongDon($donHang),
                ])
            </section>

            <section class="dh-hop dh-nhan-hang" aria-labelledby="nguoi-nhan">
                <h2 id="nguoi-nhan">Thông tin người nhận</h2>
                <dl>
                    <div><dt>Họ và tên</dt><dd>{{ $donHang->ho_ten }}</dd></div>
                    <div><dt>Số điện thoại</dt><dd>{{ $donHang->dien_thoai }}</dd></div>
                    <div><dt>Địa chỉ nhận hàng</dt><dd>{{ $donHang->dia_chi }}</dd></div>
                </dl>
                <div class="tt-thong-tin">
                    <h2>Thanh toán</h2>
                    @if ($donHang->phuong_thuc_thanh_toan)
                        <p>{{ \App\Support\ThanhToan::ten($donHang) }}</p>
                        <strong>{{ \App\Support\ThanhToan::trangThai($donHang) }}</strong>
                    @else
                        <p>Đơn cũ chưa ghi nhận phương thức thanh toán.</p>
                    @endif
                </div>
            </section>
        </div>
        <a class="dh-tiep" href="{{ url('/lich-su-don-hang') }}">← Quay lại lịch sử đơn hàng</a>
    </div>
@endsection

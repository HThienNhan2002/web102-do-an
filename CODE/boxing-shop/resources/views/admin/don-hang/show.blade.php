@extends('admin.khung')
@section('tieu_de', 'Chi tiết đơn hàng #'.$donHang->id)

@section('noi_dung')
    <a class="qt-ve" href="{{ route('admin.don-hang.index') }}">← Danh sách đơn hàng</a>
    <div class="hang qt-dau">
        <h1>Đơn hàng #{{ $donHang->id }}</h1>
        <span class="nhan {{ $donHang->trang_thai }}">{{ $tenTrangThai[$donHang->trang_thai] ?? 'Chưa xác định' }}</span>
    </div>

    <div class="qt-cot-don">
        <div class="qt-cot-chinh">
            <section class="qt-nhan">
                <h2>Thông tin người nhận</h2>
                <p><strong>{{ $donHang->ho_ten }}</strong> · {{ $donHang->dien_thoai }}</p>
                <p class="qt-dia-chi">{{ $donHang->dia_chi }}</p>
                @if ($chuDon)
                    <p class="nho">Tài khoản đặt hàng ·
                        <a href="{{ route('admin.khach-hang.show', $chuDon->id) }}">{{ $chuDon->name }} · Xem hồ sơ</a>
                    </p>
                @elseif ($donHang->user_id === null)
                    <p class="nho">Đơn vãng lai · Không liên kết tài khoản</p>
                @else
                    <p class="nho">Đơn không gắn với tài khoản khách hàng hiện có.</p>
                @endif
            </section>

            <div class="bang">
                <table class="chi-tiet" aria-label="Sản phẩm trong đơn hàng">
                    <thead>
                        <tr>
                            <th scope="col">Sản phẩm</th>
                            <th scope="col" class="so">Số đôi</th>
                            <th scope="col" class="so">Đơn giá</th>
                            <th scope="col" class="so">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($donHang->chiTiet as $dong)
                            <tr>
                                <td data-nhan="Sản phẩm">{{ $dong->sanPham?->ten ?? 'Sản phẩm #'.$dong->san_pham_id }}</td>
                                <td data-nhan="Số đôi" class="so">{{ $dong->so_luong }}</td>
                                <td data-nhan="Đơn giá" class="so">{{ number_format($dong->don_gia, 0, ',', '.') }} đ</td>
                                <td data-nhan="Thành tiền" class="so">{{ number_format($dong->so_luong * $dong->don_gia, 0, ',', '.') }} đ</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Đơn này chưa có sản phẩm.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        @if ($donHang->phan_tram_thanh_vien > 0)
                            <tr>
                                <th colspan="3" scope="row">Giá niêm yết lúc mua</th>
                                <td class="so">{{ number_format($donHang->tong_tien + $donHang->giam_thanh_vien + $donHang->giam_theo_ma, 0, ',', '.') }} đ</td>
                            </tr>
                            <tr class="qt-giam">
                                <th colspan="3" scope="row">Giảm thành viên ({{ $donHang->phan_tram_thanh_vien }}%)</th>
                                <td class="so">−{{ number_format($donHang->giam_thanh_vien, 0, ',', '.') }} đ</td>
                            </tr>
                        @endif
                        @if ($donHang->giam_theo_ma > 0)
                            <tr>
                                <th colspan="3" scope="row">Tạm tính</th>
                                <td class="so">{{ number_format($donHang->tong_tien + $donHang->giam_theo_ma, 0, ',', '.') }} đ</td>
                            </tr>
                            <tr class="qt-giam">
                                <th colspan="3" scope="row">Mã {{ $donHang->ma_giam_gia }}</th>
                                <td class="so">−{{ number_format($donHang->giam_theo_ma, 0, ',', '.') }} đ</td>
                            </tr>
                        @endif
                        <tr>
                            <th colspan="3" scope="row">Tiền hàng</th>
                            <td class="so">{{ number_format($donHang->tong_tien, 0, ',', '.') }} đ</td>
                        </tr>
                        <tr>
                            <th colspan="3" scope="row">Phí giao hàng</th>
                            <td class="so">{{ number_format($donHang->phi_giao_hang, 0, ',', '.') }} đ</td>
                        </tr>
                        <tr>
                            <th colspan="3" scope="row">Tổng thanh toán</th>
                            <td class="so"><strong>{{ number_format(\App\Support\ThanhToan::tongDon($donHang), 0, ',', '.') }} đ</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="qt-cot-phu">
            <section class="qt-thanh-toan">
                <h2>Thanh toán</h2>
                @if ($donHang->phuong_thuc_thanh_toan)
                    <p>{{ \App\Support\ThanhToan::ten($donHang) }}</p>
                    <p><strong>{{ \App\Support\ThanhToan::trangThai($donHang) }}</strong></p>
                @else
                    <p>Đơn cũ chưa ghi nhận phương thức thanh toán.</p>
                @endif
            </section>

            @if (count($tiepTheo) > 0)
                <section class="qt-trang-thai">
                    <h2>Cập nhật trạng thái</h2>
                    <form method="POST" action="{{ route('admin.don-hang.cap-nhat', $donHang->id) }}"
                          onsubmit="return this.elements.trang_thai.value !== 'da_huy' || confirm('Hủy đơn và hoàn hàng vào kho?');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="trang_thai_cu" value="{{ $donHang->trang_thai }}">
                        <label for="trang-thai">Trạng thái mới</label>
                        <select id="trang-thai" name="trang_thai" required>
                            <option value="">Chọn trạng thái</option>
                            @foreach ($tiepTheo as $ma)
                                <option value="{{ $ma }}">{{ $tenTrangThai[$ma] }}</option>
                            @endforeach
                        </select>
                        <button type="submit">Cập nhật</button>
                    </form>
                    @if (in_array('da_huy', $tiepTheo, true))
                        <p class="nho">Khi hủy đơn, hệ thống hoàn lại số lượng từng sản phẩm vào kho. Đơn đã hủy sẽ được khóa.</p>
                        @if ($donHang->phuong_thuc_thanh_toan === 'mo_phong')
                            <p class="nho">Khi hủy đơn trực tuyến, hệ thống mô phỏng hoàn tiền cho cả tiền hàng và phí giao hàng.</p>
                        @endif
                    @endif
                </section>
            @else
                <p class="nho qt-khoa">Đơn này không còn trạng thái nào để chuyển tiếp.</p>
            @endif
        </div>
    </div>
@endsection

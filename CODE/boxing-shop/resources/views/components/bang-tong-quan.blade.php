<div class="dau">
    <h1>Tổng quan cửa hàng</h1>
    <div class="ngay"><svg aria-hidden="true"><use href="#i-calendar"/></svg>
        <time datetime="{{ $homNay->toDateString() }}">{{ $homNay->format('d/m/Y') }}</time>
        <span>Giờ Việt Nam</span>
    </div>
</div>

<div class="chi-so">
    <a href="{{ route('admin.thong-ke.index', ['ky' => 'tat_ca']) }}" class="o noi-bat">
        <span><svg aria-hidden="true"><use href="#i-chart"/></svg>Tổng doanh thu</span>
        <strong>{{ number_format($tongHop['tat_ca']['doanh_thu'], 0, ',', '.') }} đ</strong>
        <small>{{ $tongHop['tat_ca']['so_don'] }} đơn hoàn thành</small>
    </a>
    <a href="{{ route('admin.don-hang.index') }}" class="o">
        <span><svg aria-hidden="true"><use href="#i-order"/></svg>Tổng đơn hàng</span>
        <strong>{{ $tongDonHang }}</strong>
        <small>Gồm cả đơn đã hủy</small>
    </a>
    <a href="{{ route('admin.khach-hang.index') }}" class="o">
        <span><svg aria-hidden="true"><use href="#i-users"/></svg>Khách hàng</span>
        <strong>{{ $tongKhachHang }}</strong>
        <small>Tài khoản khách đã đăng ký</small>
    </a>
    <a href="{{ route('admin.san-pham.index') }}" class="o">
        <span><svg aria-hidden="true"><use href="#i-box"/></svg>Mẫu sản phẩm</span>
        <strong>{{ $tongSanPham }}</strong>
        <small>Gồm cả mẫu tạm ẩn</small>
    </a>
</div>

<div class="giua">
    <section class="hop thong-ke" aria-labelledby="tieu-de-bieu-do">
        <div class="hang">
            <h2 id="tieu-de-bieu-do">Doanh thu 7 ngày qua</h2>
            <a class="di" href="{{ route('admin.thong-ke.index') }}">Xem báo cáo <svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
        </div>
        <div class="tong">
            <strong>{{ number_format($tienBayNgay, 0, ',', '.') }} đ</strong>
            <span>{{ $soDonBayNgay }} đơn hoàn thành</span>
        </div>
        <p class="phu">Tính theo ngày hoàn thành, sau ưu đãi và chưa gồm phí giao hàng.</p>

        <div class="do-thi">
            @if ($soDonBayNgay === 0)
                <p class="thong-tin">7 ngày qua chưa có đơn hoàn thành.</p>
            @elseif ($dinh === 0)
                <p class="thong-tin">Các đơn hoàn thành trong kỳ đều có tiền hàng bằng 0 đ.</p>
            @endif
            @foreach ($bayNgay as $ngay => $moc)
                @php
                    $tyLe = $dinh > 0 ? round(100 * $moc['doanh_thu'] / $dinh, 2) : 0;
                    $tien = number_format($moc['doanh_thu'], 0, ',', '.').' đ';
                @endphp
                <a class="cot" href="{{ route('admin.thong-ke.index', ['ky' => 'ngay', 'ngay' => $ngay]) }}"
                   aria-label="Báo cáo {{ $moc['nhan'] }}, {{ $moc['so_don'] }} đơn hoàn thành, {{ $tien }}">
                    <span class="vung-cot" aria-hidden="true">
                        <span class="thanh" style="height: {{ $tyLe }}%"></span>
                        <span class="chu-thich">{{ $moc['nhan'] }} · {{ $tien }}</span>
                    </span>
                    <time datetime="{{ $ngay }}">{{ $moc['nhan'] }}</time>
                </a>
            @endforeach
        </div>

        <div class="ky">
            @foreach (['ngay' => 'Hôm nay', 'thang' => 'Tháng '.$homNay->format('m/Y')] as $ma => $nhan)
                <a href="{{ route('admin.thong-ke.index', ['ky' => $ma, 'ngay' => $homNay->toDateString()]) }}">
                    <span>{{ $nhan }}</span>
                    <strong>{{ number_format($tongHop[$ma]['doanh_thu'], 0, ',', '.') }} đ</strong>
                </a>
            @endforeach
        </div>
        <details class="du-lieu">
            <summary>Xem số liệu từng ngày</summary>
            <table aria-label="Doanh thu từng ngày">
                <thead><tr><th scope="col">Ngày</th><th scope="col">Số đơn</th><th scope="col">Doanh thu</th></tr></thead>
                <tbody>
                    @foreach ($bayNgay as $ngay => $moc)
                        <tr>
                            <th scope="row"><a href="{{ route('admin.thong-ke.index', ['ky' => 'ngay', 'ngay' => $ngay]) }}">{{ $moc['nhan'] }}</a></th>
                            <td>{{ $moc['so_don'] }}</td>
                            <td>{{ number_format($moc['doanh_thu'], 0, ',', '.') }} đ</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    </section>

    <section class="hop tinh-trang" aria-labelledby="tieu-de-trang-thai">
        <h2 id="tieu-de-trang-thai">Trạng thái đơn hàng</h2>
        <p class="phu">Tất cả thời gian</p>
        <ul>
            @foreach ($tenTrangThai as $ma => $ten)
                <li>
                    <a class="muc {{ $ma }}" href="{{ route('admin.don-hang.index', ['trang_thai' => $ma]) }}">
                        <span>{{ $ten }}</span>
                        <strong>{{ $soDon->get($ma, 0) }}</strong>
                        <svg aria-hidden="true"><use href="#i-next"/></svg>
                    </a>
                </li>
            @endforeach
        </ul>
        <a class="nut" href="{{ route('admin.don-hang.index') }}">Quản lý đơn hàng <svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </section>
</div>

<section class="hop gan-day" aria-labelledby="tieu-de-gan-day">
    <div class="hang">
        <h2 id="tieu-de-gan-day">Đơn hàng mới nhất</h2>
        <a class="di" href="{{ route('admin.don-hang.index') }}">Xem tất cả <svg aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
    @if ($donMoi->isEmpty())
        <p class="trong">Chưa có đơn hàng.</p>
    @else
        <table aria-labelledby="tieu-de-gan-day">
            <thead>
                <tr>
                    <th scope="col">Mã đơn</th>
                    <th scope="col">Ngày đặt</th>
                    <th scope="col">Người nhận</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col">Tổng thanh toán</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($donMoi as $don)
                    <tr>
                        <th scope="row"><a href="{{ route('admin.don-hang.show', $don->id) }}"
                            aria-label="Xem chi tiết đơn #{{ $don->id }}">#{{ $don->id }}</a></th>
                        <td data-nhan="Ngày đặt">{{ $don->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? 'Chưa ghi nhận' }}</td>
                        <td data-nhan="Người nhận"><span>{{ $don->ho_ten }}</span></td>
                        <td data-nhan="Trạng thái">
                            <span class="nhan {{ $don->trang_thai }}">{{ $tenTrangThai[$don->trang_thai] ?? 'Chưa xác định' }}</span>
                        </td>
                        <td data-nhan="Tổng thanh toán">
                            <strong>{{ number_format(\App\Support\ThanhToan::tongDon($don), 0, ',', '.') }} đ</strong>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="phu">Tổng thanh toán của từng đơn đã gồm phí giao hàng. Chọn mã đơn để xem chi tiết.</p>
    @endif
</section>

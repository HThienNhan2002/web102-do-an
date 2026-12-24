@extends('admin.khung')
@section('tieu_de', 'Thống kê doanh thu')

@section('noi_dung')
    <div class="tk">
        <div class="hang qt-dau">
            <h1>Thống kê doanh thu</h1>
            <a class="qt-phu" href="{{ route('admin.don-hang.index') }}">Quản lý đơn hàng →</a>
        </div>
        <p class="nho">Chỉ tính đơn đã hoàn thành. Doanh thu là tiền hàng sau ưu đãi thành viên và mã giảm giá, chưa gồm phí giao hàng. Ngày và tháng tính theo giờ Việt Nam.</p>

        <form method="GET" action="{{ route('admin.thong-ke.index') }}">
            <label for="ngay">Ngày thống kê</label>
            <input type="date" id="ngay" name="ngay" value="{{ $ngayChon }}" required>
            <button type="submit" name="ky" value="ngay">Xem ngày</button>
            <a href="{{ route('admin.thong-ke.index', ['ky' => 'ngay', 'ngay' => $homNay]) }}">Hôm nay</a>
        </form>

        <div class="tk-ky" role="group" aria-label="Chọn kỳ để xem sản phẩm và đơn hàng">
            @foreach ($tongHop as $ma => $chiSo)
                <a href="{{ route('admin.thong-ke.index', ['ky' => $ma, 'ngay' => $ngayChon]) }}"
                    aria-current="{{ $ky === $ma ? 'page' : 'false' }}">
                    <span>{{ $tieuDe[$ma] }}</span>
                    <strong>{{ number_format($chiSo['doanh_thu'], 0, ',', '.') }} đ</strong>
                    <span>{{ $chiSo['so_don'] }} đơn hoàn thành</span>
                </a>
            @endforeach
        </div>
        <p class="nho">Chọn một ô doanh thu để xem chi tiết bên dưới.</p>

        <div class="hang tk-tong">
            <h2>{{ $tieuDe[$ky] }}</h2>
            <p>{{ $tongHop[$ky]['so_don'] }} đơn · {{ $soDoi }} đôi đã bán</p>
        </div>

        @if ($tongHop[$ky]['so_don'] === 0)
            <section class="tk-trong">
                <h2>Chưa có đơn hoàn thành trong kỳ này</h2>
                <a href="{{ route('admin.thong-ke.index') }}">Xem tất cả thời gian</a>
            </section>
        @else
            <div class="tk-bang">
                <section>
                    <h3>Sản phẩm bán chạy</h3>
                    <p class="nho">Xếp theo số đôi đã bán, tối đa 5 mẫu. Giá trị từng mẫu tính trước khi trừ mã giảm giá của cả đơn.</p>
                    <ol>
                        @forelse ($banChay as $sp)
                            <li>
                                <div class="hang">
                                    <div class="ten">
                                        <strong>{{ $sp->ten ?? 'Sản phẩm #'.$sp->san_pham_id }}</strong>
                                        <div class="nho">{{ $sp->so_doi }} đôi</div>
                                    </div>
                                    <span class="gia">{{ number_format($sp->thanh_tien, 0, ',', '.') }} đ</span>
                                </div>
                                <div class="tk-thanh" aria-hidden="true">
                                    <i style="width: {{ round(100 * $sp->so_doi / max(1, $banChay->first()->so_doi), 1) }}%"></i>
                                </div>
                            </li>
                        @empty
                            <li>Chưa có chi tiết sản phẩm.</li>
                        @endforelse
                    </ol>
                </section>

                <section>
                    <h3>Đơn hoàn thành gần nhất</h3>
                    <p class="nho">Số tiền dưới đây chưa gồm phí giao hàng. Chọn mã đơn để xem chi tiết.</p>
                    <ol>
                        @foreach ($donGanDay as $don)
                            <li class="hang">
                                <div>
                                    <a href="{{ route('admin.don-hang.show', $don->id) }}">Đơn #{{ $don->id }}</a>
                                    <div class="nho">{{ $don->thoi_gian }}</div>
                                </div>
                                <strong class="gia">{{ number_format($don->tong_tien, 0, ',', '.') }} đ</strong>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>
        @endif
    </div>
@endsection

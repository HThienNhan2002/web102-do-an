@extends('admin.don-hang.layout')
@section('tieu_de', 'Thống kê doanh thu')

@section('noi_dung')
    <style>
        .tk { font-variant-numeric: tabular-nums; }
        .tk h1 { margin: 0 0 4px; }
        .tk :focus-visible { outline: 3px solid #2976be; outline-offset: 3px; }
        .tk form { margin: 22px 0 16px; gap: 10px; }
        .tk input { font: inherit; color: inherit; background: white; border-radius: 6px;
            border: 1px solid #adb7c5; padding: 7px 10px; max-width: 100%; }
        .tk-ky, .tk-bang { display: grid; gap: 14px; }
        .tk-ky { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .tk-ky a { padding: 16px 18px; border: 1px solid #cbd3de; border-radius: 10px;
            background: white; color: #344255; text-decoration: none; }
        .tk-ky a:hover { border-color: #9b2520; }
        .tk-ky [aria-current="page"] { background: #202a37; border-color: #202a37; color: white; }
        .tk-ky strong { display: block; margin: 5px 0; font-size: clamp(20px, 2.25vw, 27px); overflow-wrap: anywhere; }
        .tk-ky span { font-size: 14px; }
        .tk-tong { margin: 26px 0 12px; }
        .tk-tong h2 { margin: 0; }
        .tk-tong p { margin: 0; font-weight: 600; }
        .tk-bang { grid-template-columns: 1.1fr 1fr; }
        .tk-bang section { min-width: 0; margin: 0; }
        .tk-bang h3 { font-size: 17px; margin: 0 0 6px; }
        .tk-bang ol { list-style: none; padding: 0; margin: 0; }
        .tk-bang li { padding: 15px 0; border-bottom: 1px solid #e5e8ec; }
        .tk-bang li:last-child { border-bottom: none; padding-bottom: 0; }
        .tk-bang .hang { gap: 5px 12px; }
        .tk-bang .ten { overflow-wrap: anywhere; }
        .tk-bang .gia { text-align: right; white-space: nowrap; }
        .tk-thanh { height: 6px; background: #ebeff3; border-radius: 5px; margin-top: 9px; }
        .tk-thanh i { display: block; height: 100%; background: #a82c25; border-radius: 5px; }
        .tk-trong { padding: 30px 20px; text-align: center; }
        @media (max-width: 820px) {
            .tk-bang { grid-template-columns: minmax(0, 1fr); }
            .tk-ky { gap: 8px; }
            .tk-ky a { padding: 12px; }
        }
        @media (max-width: 680px) {
            .tk-ky { grid-template-columns: 1fr; }
            .tk-ky a { display: grid; grid-template-columns: 1fr auto; gap: 1px 10px; align-items: center; }
            .tk-ky strong { grid-column: 2; grid-row: 1 / 3; font-size: 18px; text-align: right; }
            .tk-ky span { font-size: 13px; }
            .tk form label { flex-basis: 100%; }
        }
    </style>

    <div class="tk">
        <div class="hang">
            <h1>Thống kê doanh thu</h1>
            <a href="{{ route('admin.don-hang.index') }}">Quản lý đơn hàng →</a>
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

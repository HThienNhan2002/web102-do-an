<section class="tt-xac-nhan" aria-labelledby="tt-ma-don">
    <div class="tt-dau">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9.5"/><path d="m7.5 12 3 3 6-6"/>
        </svg>
        <div>
            <strong role="status">Đặt hàng thành công</strong>
            <h1 id="tt-ma-don">Đơn hàng #{{ $donVuaDat->id }}</h1>
        </div>
    </div>
    <dl>
        <div><dt>Phương thức</dt><dd>{{ \App\Support\ThanhToan::ten($donVuaDat) }}</dd></div>
        <div><dt>Thanh toán</dt><dd>{{ \App\Support\ThanhToan::trangThai($donVuaDat) }}</dd></div>
        <div><dt>Tiền hàng</dt><dd>{{ number_format($donVuaDat->tong_tien, 0, ',', '.') }} đ</dd></div>
        <div><dt>Phí giao hàng</dt><dd>{{ number_format($donVuaDat->phi_giao_hang, 0, ',', '.') }} đ</dd></div>
        <div class="tt-tong">
            <dt>Tổng thanh toán</dt>
            <dd>{{ number_format(\App\Support\ThanhToan::tongDon($donVuaDat), 0, ',', '.') }} đ</dd>
        </div>
    </dl>
    @guest
        <p>Bạn có thể xem lại đơn này trong lịch sử đơn hàng của phiên hiện tại.</p>
    @endguest
    <div class="tt-nut">
        <a class="nut nut-do" href="{{ route('don-hang.chi-tiet', ['id' => $donVuaDat->id]) }}">Xem chi tiết đơn hàng
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
        </a>
        <a href="{{ url('/') }}#san-pham">Tiếp tục mua hàng</a>
    </div>
</section>

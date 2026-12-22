<div class="tv-chi-tiet">
    <div class="dh-hang">
        <span>Tiền hàng ({{ $tongDoi }} đôi)</span>
        <strong>{{ number_format($tienHang, 0, ',', '.') }} đ</strong>
    </div>
    <div class="dh-hang">
        <span>Phí giao hàng</span>
        <strong>{{ number_format($phiGiaoHang, 0, ',', '.') }} đ</strong>
    </div>
</div>
<div class="dh-hang dh-tong tt-tong">
    <span>Tổng thanh toán</span>
    <strong>{{ number_format($tongThanhToan, 0, ',', '.') }} đ</strong>
</div>

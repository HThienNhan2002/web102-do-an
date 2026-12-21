@if ($soTienMa > 0)
    <div class="tv-chi-tiet">
        <div class="dh-hang">
            <span>Tạm tính</span>
            <strong>{{ number_format($tamTinh, 0, ',', '.') }} đ</strong>
        </div>
        <div class="dh-hang tv-giam">
            <span>Mã {{ $tenMa }}</span>
            <strong>−{{ number_format($soTienMa, 0, ',', '.') }} đ</strong>
        </div>
    </div>
@endif

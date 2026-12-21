@if ($phanTram > 0)
    <div class="tv-chi-tiet">
        <div class="dh-hang">
            <span>Giá niêm yết</span>
            <strong>{{ number_format($giaGoc, 0, ',', '.') }} đ</strong>
        </div>
        <div class="dh-hang tv-giam">
            <span>Giảm thành viên ({{ $phanTram }}%)</span>
            <strong>−{{ number_format($giam, 0, ',', '.') }} đ</strong>
        </div>
    </div>
@endif

@if ($bangGia->phanTram > 0)
    <p class="tv-nhan tv-thanh-vien">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M3 4h9l9 9-8 8-10-10Z"/><circle cx="8" cy="8.5" r="1.2"/>
        </svg>
        Giá thành viên · Đã giảm {{ $bangGia->phanTram }}%
    </p>
@else
    <p class="tv-nhan">
        Giá niêm yết
        @if (auth()->guest() && $bangGia->mucCaiDat > 0)
            · Thành viên được giảm {{ $bangGia->mucCaiDat }}%
        @endif
    </p>
@endif

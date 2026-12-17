{{-- Vẫn có thể gõ trực tiếp nếu trình duyệt tắt JavaScript. --}}
<div class="mh-bo-dem" data-bo-dem>
    <button type="button" data-giam aria-label="Giảm số đôi {{ $sanPham->ten }}" hidden>
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg>
    </button>
    <input id="so-luong-{{ $sanPham->id }}" name="so_luong" type="number" inputmode="numeric"
           aria-label="Số đôi {{ $sanPham->ten }}" min="1" max="{{ $toiDa }}" step="1"
           value="{{ $giaTri }}" required>
    <button type="button" data-tang aria-label="Tăng số đôi {{ $sanPham->ten }}" hidden>
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
    </button>
</div>

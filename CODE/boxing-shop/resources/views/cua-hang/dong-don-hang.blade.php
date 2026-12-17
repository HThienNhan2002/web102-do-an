{{-- Dùng chung hai trang. Đơn đã lưu luôn truyền đơn giá lúc mua. --}}
<div class="dh-dong">
    <div class="hinh dh-anh" aria-hidden="true">
        @if ($mau?->hinh_anh)
            <img src="{{ asset('storage/'.$mau->hinh_anh) }}" alt="" loading="lazy">
        @else
            <span class="chua-co-anh">Chưa có ảnh</span>
        @endif
    </div>
    <div class="dh-mo-ta">
        <strong>{{ $mau?->ten ?? 'Sản phẩm #'.$maMau }}</strong>
        <p>{{ $soDoi }} đôi × {{ number_format($donGia, 0, ',', '.') }} đ</p>
        @if (!empty($canhBao))
            <p class="dh-loi">{{ $canhBao }}</p>
        @endif
    </div>
    <strong class="dh-thanh-tien">{{ number_format($soDoi * $donGia, 0, ',', '.') }} đ</strong>
</div>

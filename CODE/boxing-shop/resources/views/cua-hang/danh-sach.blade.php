@php
    // Ưu tiên giới thiệu mẫu có giá thấp nhất trong số mẫu còn hàng.
    $mauGoiY = $cacMau->where('tonkho', '>', 0)->sortBy('gia')->first();
@endphp
<div class="tv-dau">
    <div class="tong-mau" data-dem>{{ $cacMau->count() }} mẫu găng</div>
    @include('cua-hang.nhan-gia')
</div>
<div class="luoi" data-luoi>
    @forelse ($cacMau as $sp)
        @php
            $coHang = $sp->tonkho > 0;
            $duTon = ($gioHienTai[$sp->id] ?? 0) >= $sp->tonkho;
            $chiTiet = url('/gang-tay-'.$sp->oz.'-oz');
            $donGia = $bangGia->donGia((int) $sp->gia);
        @endphp
        <article class="mau" data-san-pham data-gia="{{ $donGia }}" data-oz="{{ $sp->oz }}" data-stt="{{ $loop->index }}">
            <a class="lien-ket-mau" href="{{ $chiTiet }}">
                <div class="hinh">
                    @if ($sp->hinh_anh)
                        <img src="{{ asset('storage/'.$sp->hinh_anh) }}" alt="{{ $sp->ten }}" loading="lazy" decoding="async">
                    @else
                        <span class="chua-co-anh">Chưa có ảnh</span>
                    @endif
                    @if (!$coHang)
                        <span class="nhan-mau het">Hết hàng</span>
                    @elseif ($sp->id === $mauGoiY?->id)
                        <span class="nhan-mau">Nổi bật</span>
                    @endif
                </div>
                <h3>{{ $sp->ten }}</h3>
            </a>
            @if ($sp->ten_danh_muc)
                <span class="dm-ten">{{ $sp->ten_danh_muc }}</span>
            @endif
            <div class="mo-ta">
                <span>{{ $sp->mau }}</span>
                @if ($coHang)
                    <span class="ton">Còn {{ $sp->tonkho }} đôi</span>
                @else
                    <span class="tam-het">Tạm hết</span>
                @endif
            </div>
            <div class="gia-va-gio">
                <div class="tv-gia">
                    <strong class="gia">{{ number_format($donGia, 0, ',', '.') }} đ</strong>
                    @if ($donGia < $sp->gia)
                        <del><span class="an">Giá niêm yết </span>{{ number_format($sp->gia, 0, ',', '.') }} đ</del>
                    @endif
                </div>
                @if ($coHang && !$duTon)
                    <form method="POST" action="{{ route('gio-hang.them', ['id' => $sp->id]) }}">
                        @csrf
                        <input type="hidden" name="so_luong" value="1">
                        <button class="them" type="submit" aria-label="Thêm một đôi {{ $sp->ten }} vào giỏ" title="Thêm 1 đôi vào giỏ">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 7h16l1 14H3L4 7Z"/><path d="M8.5 9V6a3.5 3.5 0 0 1 7 0v3M9 14.5h6m-3-3v6"/>
                            </svg>
                        </button>
                    </form>
                @else
                    <a class="xem-them" href="{{ $coHang ? url('/gio-hang') : $chiTiet }}">
                        {{ $coHang ? 'Xem giỏ' : 'Chi tiết' }} <span aria-hidden="true">↗</span>
                    </a>
                @endif
            </div>
        </article>
    @empty
        <div class="trong">
            <h3>Chưa tìm thấy mẫu găng phù hợp</h3>
            <p>Thử đổi danh mục, từ khóa hoặc khoảng giá.</p>
            <a href="{{ url('/') }}#san-pham" data-xoa-loc>Xóa bộ lọc</a>
        </div>
    @endforelse
</div>

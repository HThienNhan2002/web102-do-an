{{-- Dùng chung trong form riêng của giỏ và form đặt hàng. Không lồng hai thẻ form. --}}
@if (!auth()->user()?->is_admin || $tinhTien['maGiamGia'] !== null)
    @php
        $dangChon = $tinhTien['maGiamGia'];
        $loiMa = $tinhTien['loiMa'] ?? session('loi_ma');
        $maNhap = session('ma_vua_nhap', old('ma_nhap', ''));
    @endphp
    <div id="ma-giam-gia" class="mg-vung" data-khu-ma>
        <input type="hidden" name="trang_ma" value="{{ $trangMa }}">
        @if ($dangChon !== null)
            <div class="mg-hang mg-da-chon">
                <div>
                    <span class="mg-nhan">{{ $tinhTien['loiMa'] ? 'Mã chưa đủ điều kiện' : 'Đã áp dụng mã' }}</span>
                    <strong class="mg-ma">{{ $dangChon }}</strong>
                </div>
                <button type="submit" class="mg-bo" formnovalidate formaction="{{ route('ma-giam-gia.bo') }}">Bỏ mã</button>
            </div>
        @else
            <label class="mg-nhan" for="ma-nhap">Mã giảm giá</label>
            <div class="mg-hang">
                <input id="ma-nhap" type="text" name="ma_nhap" maxlength="20"
                       value="{{ is_string($maNhap) ? $maNhap : '' }}" autocomplete="off" autocapitalize="characters"
                       spellcheck="false" placeholder="Nhập mã" aria-describedby="goi-y-ma{{ $loiMa ? ' loi-ma' : '' }}"
                       @if ($loiMa) aria-invalid="true" @endif>
                <button type="submit" class="mg-ap-dung" formnovalidate formaction="{{ route('ma-giam-gia.ap-dung') }}">Áp dụng</button>
            </div>
            <p id="goi-y-ma" class="mg-goi-y">Mỗi đơn dùng một mã. Tính trên tiền hàng sau ưu đãi thành viên.</p>
        @endif
        @if ($loiMa)
            <p id="loi-ma" class="mg-loi" role="alert">{{ $loiMa }}</p>
        @elseif (session('da_bo_ma'))
            <p role="status" class="mg-goi-y">Đã bỏ mã giảm giá.</p>
        @endif
    </div>
@endif

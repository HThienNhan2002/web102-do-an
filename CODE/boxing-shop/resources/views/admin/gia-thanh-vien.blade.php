@extends('admin.khung')
@section('tieu_de', 'Giá thành viên')

@section('noi_dung')
    <div class="gtv">
        <h1>Giá thành viên</h1>
        <div class="gtv-cot">
            <section class="gtv-ap-dung">
                <div class="dong">
                    <h2>Mức giảm đang áp dụng</h2>
                    <strong class="gia">{{ $muc > 0 ? $muc.'%' : 'Đã tắt' }}</strong>
                </div>
                <p>Khách hàng đăng nhập được giảm trên từng đôi găng. Khách vãng lai và tài khoản quản trị mua theo giá niêm yết.</p>
                @if ($mau)
                    <hr>
                    <p class="gtv-mau">{{ $mau->ten }}</p>
                    <div class="dong">
                        <span>Giá niêm yết</span>
                        <span>{{ number_format($mau->gia, 0, ',', '.') }} đ</span>
                    </div>
                    <div class="dong">
                        <strong>Giá thành viên</strong>
                        <strong>{{ number_format($giaMau, 0, ',', '.') }} đ</strong>
                    </div>
                @endif
            </section>
            <section>
                <h2>Điều chỉnh ưu đãi</h2>
                <p class="nho" id="huong-dan-giam">Nhập số nguyên từ 0 đến 99. Nhập 0 để tắt. Đơn đã đặt giữ nguyên giá lúc mua.</p>
                @php
                    $daNhap = old('phan_tram', $muc);
                @endphp
                <form action="{{ route('admin.gia-thanh-vien.cap-nhat') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <label for="phan-tram">Mức giảm (%)</label>
                    <input id="phan-tram" type="number" name="phan_tram" min="0" max="99" step="1"
                           required inputmode="numeric" aria-describedby="huong-dan-giam"
                           value="{{ is_numeric($daNhap) ? $daNhap : $muc }}"
                           @error('phan_tram') aria-invalid="true" @enderror>
                    <button type="submit">Lưu mức giảm</button>
                </form>
            </section>
        </div>
    </div>
@endsection

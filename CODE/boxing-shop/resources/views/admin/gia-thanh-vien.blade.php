@extends('admin.don-hang.layout')
@section('tieu_de', 'Giá thành viên')

@section('noi_dung')
    <style>
        .gtv { max-width:740px; margin-inline:auto }
        .gtv input { font:inherit; width:6em; padding:10px; border:1px solid #adb7c5; border-radius:6px }
        .gtv form { margin-top:18px }
        .gtv label { font-weight:600 }
        .gtv .gia { color:#146447; font-size:22px }
        .gtv .dong { display:flex; align-items:baseline; flex-wrap:wrap; justify-content:space-between; gap:6px 12px }
        .gtv .muc { display:inline-flex; align-items:center; gap:8px }
        .gtv hr { border:0; border-top:1px solid #e5e8ec; margin:16px 0 }
    </style>
    <div class="gtv">
        <a href="{{ route('admin.index') }}">← Trang quản trị</a>
        <h1>Giá thành viên</h1>
        <section>
            <div class="dong">
                <h2>Mức giảm đang áp dụng</h2>
                <strong class="gia">{{ $muc > 0 ? $muc.'%' : 'Đã tắt' }}</strong>
            </div>
            <p>Khách hàng đăng nhập được giảm trên từng đôi găng. Khách vãng lai và tài khoản quản trị mua theo giá niêm yết.</p>
            @if ($mau)
                <hr>
                <p>{{ $mau->ten }}</p>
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
@endsection

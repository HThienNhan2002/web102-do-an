@extends('admin.khung')
@section('tieu_de', 'Quản lý đơn hàng')

@push('css_admin')
    <link rel="stylesheet" href="{{ asset('boxing/admin-tra-cuu.css') }}">
@endpush

@section('noi_dung')
    <div class="tc">
        <div class="tc-dau">
            <h1>Quản lý đơn hàng</h1>
            <a class="qt-phu" href="{{ route('admin.khach-hang.index') }}">Tra cứu khách hàng →</a>
        </div>

        <form class="tc-loc" method="GET" action="{{ route('admin.don-hang.index') }}" role="search">
            <div>
                <label for="tu-khoa">Tìm đơn hàng</label>
                <input type="search" autocomplete="off" id="tu-khoa" name="tu_khoa" value="{{ $tuKhoa }}"
                       maxlength="255" placeholder="Mã đơn, tên, điện thoại hoặc email" aria-describedby="goi-y">
            </div>
            <div>
                <label for="trang-thai">Trạng thái đơn</label>
                <select id="trang-thai" name="trang_thai">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($tenTrangThai as $ma => $ten)
                        <option value="{{ $ma }}" @selected($ma === $trangThai)>{{ $ten }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"><svg aria-hidden="true"><use href="#i-tim"/></svg>Tìm đơn</button>
            <a class="qt-xoa-loc" href="{{ route('admin.don-hang.index') }}">Xóa lọc</a>
            <p id="goi-y" class="nho">Nhập #10 để tìm đúng đơn số 10. Có thể tìm theo người nhận hoặc hồ sơ khách hàng.</p>
        </form>

        <div class="tc-dem">
            <strong>{{ $danhSachDonHang->total() }} đơn hàng</strong>
            @if ($trangThai)
                <span class="nhan {{ $trangThai }}">{{ $tenTrangThai[$trangThai] }}</span>
            @endif
        </div>
        @include('admin.don-hang.bang', ['loiTrong' => 'Không có đơn hàng phù hợp.'])
    </div>
@endsection

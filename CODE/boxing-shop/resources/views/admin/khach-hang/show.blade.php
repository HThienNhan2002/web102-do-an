@extends('admin.khung')
@section('tieu_de', 'Hồ sơ khách hàng')

@push('css_admin')
    <link rel="stylesheet" href="{{ asset('boxing/admin-tra-cuu.css') }}">
@endpush

@section('noi_dung')
    <div class="tc">
        <a class="qt-ve" href="{{ route('admin.khach-hang.index') }}">← Danh sách khách hàng</a>
        <div class="tc-dau">
            <h1>{{ $khach->name }}</h1>
            @include('admin.khach-hang.xac-minh')
        </div>
        <section class="tc-ho-so" aria-labelledby="tieu-de-ho-so">
            <h2 id="tieu-de-ho-so">Hồ sơ khách hàng #{{ $khach->id }}</h2>
            <dl>
                <div>
                    <dt>Email</dt>
                    <dd>{{ $khach->email }}</dd>
                </div>
                <div>
                    <dt>Số điện thoại</dt>
                    <dd>{{ $khach->dien_thoai ?: 'Chưa cập nhật' }}</dd>
                </div>
                <div>
                    <dt>Ngày đăng ký</dt>
                    <dd>{{ $khach->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') ?? 'Chưa ghi nhận' }}</dd>
                </div>
                <div class="tc-dia-chi">
                    <dt>Địa chỉ đã lưu</dt>
                    <dd>{{ $khach->dia_chi ?: 'Chưa cập nhật' }}</dd>
                </div>
            </dl>
        </section>

        <div class="tc-dem">
            <h2>Đơn hàng của tài khoản ({{ $danhSachDonHang->total() }})</h2>
            <a href="{{ route('admin.don-hang.index') }}">Tất cả đơn hàng →</a>
        </div>
        <p class="nho">Gồm cả đơn đã hủy. Người nhận trên từng đơn có thể khác chủ tài khoản.</p>
        @include('admin.don-hang.bang', ['loiTrong' => 'Tài khoản này chưa có đơn hàng.'])
    </div>
@endsection

@extends('admin.khung')
@section('tieu_de', 'Tra cứu khách hàng')

@push('css_admin')
    <link rel="stylesheet" href="{{ asset('boxing/admin-tra-cuu.css') }}">
@endpush

@section('noi_dung')
    <div class="tc">
        <div class="tc-dau">
            <h1>Tra cứu khách hàng</h1>
            <a class="qt-phu" href="{{ route('admin.don-hang.index') }}">Quản lý đơn hàng →</a>
        </div>
        <form class="tc-loc" method="GET" action="{{ route('admin.khach-hang.index') }}" role="search">
            <div>
                <label for="tu-khoa">Tìm khách hàng</label>
                <input type="search" autocomplete="off" name="tu_khoa" id="tu-khoa" maxlength="255"
                       placeholder="Họ tên, email hoặc số điện thoại" value="{{ $tuKhoa }}">
            </div>
            <div>
                <label for="xac-minh">Xác minh email</label>
                <select id="xac-minh" name="xac_minh">
                    <option value="">Tất cả tài khoản</option>
                    <option value="da" @selected($xacMinh === 'da')>Đã xác minh</option>
                    <option value="cho" @selected($xacMinh === 'cho')>Chưa xác minh</option>
                </select>
            </div>
            <button type="submit"><svg aria-hidden="true"><use href="#i-tim"/></svg>Tìm khách</button>
            <a class="qt-xoa-loc" href="{{ route('admin.khach-hang.index') }}">Xóa lọc</a>
        </form>

        <div class="tc-dem">
            <strong>{{ $danhSachKhach->total() }} khách hàng</strong>
            <span class="nho">Chỉ gồm tài khoản khách đã đăng ký</span>
        </div>
        <div class="bang">
            <table class="danh-sach" aria-label="Danh sách khách hàng">
                <thead>
                    <tr>
                        <th scope="col">Khách hàng</th>
                        <th scope="col">Điện thoại</th>
                        <th scope="col">Trạng thái tài khoản</th>
                        <th scope="col" class="so">Số đơn</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($danhSachKhach as $khach)
                        <tr>
                            <td data-nhan="Khách hàng">
                                <div class="tc-chu"><strong>{{ $khach->name }}</strong><div class="nho">{{ $khach->email }}</div></div>
                            </td>
                            <td data-nhan="Điện thoại">{{ $khach->dien_thoai ?: 'Chưa cập nhật' }}</td>
                            <td data-nhan="Trạng thái">@include('admin.khach-hang.xac-minh')</td>
                            <td data-nhan="Số đơn" class="so">{{ $khach->so_don }}</td>
                            <td>
                                <a class="tc-mo" href="{{ route('admin.khach-hang.show', $khach->id) }}"
                                   aria-label="Xem hồ sơ của {{ $khach->name }}">Xem hồ sơ</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tc-trong">{{ $tuKhoa !== '' || $xacMinh ? 'Không có khách hàng phù hợp.' : 'Chưa có khách hàng đăng ký.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.phan-trang', ['trang' => $danhSachKhach])
    </div>
@endsection

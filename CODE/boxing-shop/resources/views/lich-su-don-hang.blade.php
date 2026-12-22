@extends('cua-hang.khung')
@section('tieu_de', 'Lịch sử đơn hàng')

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/don-hang.css') }}">
    <link rel="stylesheet" href="{{ asset('boxing/thanh-toan.css') }}">
    <div class="khung dh">
        <nav class="dh-duong-dan" aria-label="Vị trí hiện tại">
            <a href="{{ url('/') }}">Trang chủ</a>
            <span aria-current="page">Đơn hàng</span>
        </nav>
        <h1>Lịch sử đơn hàng</h1>
        @guest
            <p class="dh-phu dh-khach">Bạn đang xem các đơn đã đặt với tư cách khách trong phiên truy cập này.</p>
        @endguest

        @if (count($danhSachDonHang) > 0)
            <table class="dh-bang" aria-label="Các đơn hàng của bạn">
                <thead>
                    <tr>
                        <th scope="col">Mã đơn</th>
                        <th scope="col">Ngày đặt</th>
                        <th scope="col">Người nhận</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col" class="dh-so">Tổng tiền</th>
                        <th scope="col"><span class="an">Thao tác</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($danhSachDonHang as $don)
                        <tr>
                            <th scope="row" class="dh-ma">#{{ $don->id }}</th>
                            <td class="dh-ngay">{{ $don->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="dh-ten"><span class="dh-nhan-cot">Người nhận</span>{{ $don->ho_ten }}</td>
                            <td class="dh-trang-thai">
                                @include('cua-hang.nhan-don-hang', ['maTrangThai' => $don->trang_thai])
                            </td>
                            <td class="dh-so">
                                <span class="dh-nhan-cot">Tổng tiền</span>
                                <strong>{{ number_format(\App\Support\ThanhToan::tongDon($don), 0, ',', '.') }} đ</strong>
                                @if ($don->phi_giao_hang > 0)
                                    <small class="tt-tien-hang">Tiền hàng {{ number_format($don->tong_tien, 0, ',', '.') }} đ</small>
                                @endif
                            </td>
                            <td class="dh-mo">
                                <a href="{{ url('/lich-su-don-hang/'.$don->id) }}" aria-label="Xem chi tiết đơn #{{ $don->id }}">
                                    Xem chi tiết
                                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($danhSachDonHang instanceof \Illuminate\Contracts\Pagination\Paginator && $danhSachDonHang->hasPages())
                <nav class="dh-hang dh-phan-trang" aria-label="Phân trang đơn hàng">
                    @if ($danhSachDonHang->previousPageUrl())
                        <a href="{{ $danhSachDonHang->previousPageUrl() }}">← Trang trước</a>
                    @endif
                    <span>Trang {{ $danhSachDonHang->currentPage() }}</span>
                    @if ($danhSachDonHang->nextPageUrl())
                        <a href="{{ $danhSachDonHang->nextPageUrl() }}">Trang sau →</a>
                    @endif
                </nav>
            @endif
            <a class="dh-tiep" href="{{ url('/') }}#san-pham">← Tiếp tục mua hàng</a>
        @else
            <section class="dh-trong">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 3h14v18l-3.5-2-3.5 2-3.5-2L5 21V3Zm4 5h6m-6 4h5"/>
                </svg>
                <h2>Chưa có đơn hàng</h2>
                <p>Đơn hàng sẽ xuất hiện ở đây sau khi bạn đặt thành công.</p>
                <a href="{{ url('/') }}#san-pham" class="nut nut-do">Chọn găng tay</a>
            </section>
        @endif
    </div>
@endsection

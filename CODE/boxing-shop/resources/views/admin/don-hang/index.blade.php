@extends('admin.don-hang.layout')
@section('tieu_de', 'Quản lý đơn hàng')

@section('noi_dung')
    <h1>Quản lý đơn hàng</h1>

    <div class="hang">
        <form method="GET" action="{{ route('admin.don-hang.index') }}">
            <label for="trang-thai">Trạng thái</label>
            <select id="trang-thai" name="trang_thai">
                <option value="">Tất cả</option>
                @foreach ($tenTrangThai as $ma => $ten)
                    <option value="{{ $ma }}" @selected($ma === $trangThai)>{{ $ten }}</option>
                @endforeach
            </select>
            <button type="submit">Lọc đơn</button>
        </form>
        <strong>{{ $danhSachDonHang->total() }} đơn hàng</strong>
    </div>

    <div class="bang">
        <table class="danh-sach" aria-label="Danh sách đơn hàng">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Người nhận</th>
                    <th class="so">Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($danhSachDonHang as $donHang)
                    <tr>
                        <td data-nhan="Mã đơn"><strong>#{{ $donHang->id }}</strong></td>
                        <td data-nhan="Ngày đặt">{{ $donHang->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? '—' }}</td>
                        <td data-nhan="Người nhận">{{ $donHang->ho_ten }}</td>
                        <td data-nhan="Tổng tiền" class="so">
                            <div>
                                <strong>{{ number_format(\App\Support\ThanhToan::tongDon($donHang), 0, ',', '.') }} đ</strong>
                                @if ($donHang->phi_giao_hang > 0)
                                    <div class="nho">Tiền hàng {{ number_format($donHang->tong_tien, 0, ',', '.') }} đ</div>
                                @endif
                            </div>
                        </td>
                        <td data-nhan="Trạng thái">
                            <span class="nhan {{ $donHang->trang_thai }}">{{ $tenTrangThai[$donHang->trang_thai] ?? 'Chưa xác định' }}</span>
                        </td>
                        <td>
                            <a href="{{ route('admin.don-hang.show', $donHang->id) }}"
                               aria-label="Xem chi tiết đơn #{{ $donHang->id }}">Xem chi tiết</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Không có đơn hàng phù hợp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($danhSachDonHang->hasPages())
        <div class="hang">
            @if (!$danhSachDonHang->onFirstPage())
                <a href="{{ $danhSachDonHang->previousPageUrl() }}">← Trang trước</a>
            @endif
            <span>Trang {{ $danhSachDonHang->currentPage() }} / {{ $danhSachDonHang->lastPage() }}</span>
            @if ($danhSachDonHang->hasMorePages())
                <a href="{{ $danhSachDonHang->nextPageUrl() }}">Trang sau →</a>
            @endif
        </div>
    @endif
@endsection

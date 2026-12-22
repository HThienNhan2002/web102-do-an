<div class="bang">
    <table class="danh-sach" aria-label="Danh sách đơn hàng">
        <thead>
            <tr>
                <th scope="col">Mã đơn</th>
                <th scope="col">Ngày đặt</th>
                <th scope="col">Người nhận</th>
                <th scope="col" class="so">Tổng tiền</th>
                <th scope="col">Trạng thái</th>
                <th scope="col">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($danhSachDonHang as $donHang)
                <tr>
                    <td data-nhan="Mã đơn"><strong>#{{ $donHang->id }}</strong></td>
                    <td data-nhan="Ngày đặt">{{ $donHang->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? '—' }}</td>
                    <td data-nhan="Người nhận">
                        <div class="tc-chu">
                            <strong>{{ $donHang->ho_ten }}</strong>
                            <div class="nho">{{ $donHang->dien_thoai }}</div>
                            @if ($donHang->user_id === null)
                                <div class="nho">Vãng lai</div>
                            @endif
                        </div>
                    </td>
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
                        <a class="tc-mo" href="{{ route('admin.don-hang.show', $donHang->id) }}"
                           aria-label="Xem chi tiết đơn #{{ $donHang->id }}">Xem chi tiết</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="tc-trong">{{ $loiTrong }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('admin.phan-trang', ['trang' => $danhSachDonHang])

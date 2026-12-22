<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use App\Support\TraCuu;
use App\Support\TrangThaiDonHang;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminKhachHangController extends Controller
{
    public function index(Request $request): View
    {
        $boLoc = $request->validate([
            'tu_khoa' => ['nullable', 'string', 'max:255'],
            'xac_minh' => ['nullable', 'string', 'in:da,cho'],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [
            'tu_khoa.*' => 'Nhập từ khóa không quá 255 ký tự.',
            'xac_minh.*' => 'Chọn trạng thái xác minh trong danh sách.',
            'page.*' => 'Số trang không hợp lệ.',
        ]);

        $tuKhoa = trim($boLoc['tu_khoa'] ?? '');
        $xacMinh = $boLoc['xac_minh'] ?? null;
        $query = TraCuu::khachHang($tuKhoa)
            ->select('id', 'name', 'email', 'dien_thoai', 'email_verified_at')
            ->selectSub(
                DonHang::query()->selectRaw('COUNT(*)')->whereColumn('don_hangs.user_id', 'users.id'),
                'so_don'
            );

        if ($xacMinh === 'da') {
            $query->whereNotNull('email_verified_at');
        } elseif ($xacMinh === 'cho') {
            $query->whereNull('email_verified_at');
        }

        $danhSachKhach = $query->orderByDesc('users.id')->paginate(10)
            ->appends($request->only('tu_khoa', 'xac_minh'));

        return view('admin.khach-hang.index', compact('danhSachKhach', 'tuKhoa', 'xacMinh'));
    }

    public function show(Request $request, int $id): View
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1']], [
            'page.*' => 'Số trang không hợp lệ.',
        ]);

        // Điều kiện is_admin = false áp dụng cả khi truy cập trực tiếp bằng ID.
        $khach = TraCuu::khachHang()->findOrFail($id, [
            'id', 'name', 'email', 'dien_thoai', 'dia_chi', 'created_at', 'email_verified_at',
        ]);

        // Dùng liên kết tại lúc mua. Không gán đơn vãng lai theo tên hay số điện thoại.
        $danhSachDonHang = DonHang::query()->where('user_id', $khach->id)
            ->orderByDesc('id')->paginate(10);

        return view('admin.khach-hang.show', [
            'khach' => $khach,
            'danhSachDonHang' => $danhSachDonHang,
            'tenTrangThai' => TrangThaiDonHang::TEN,
        ]);
    }
}

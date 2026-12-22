<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use App\Models\SanPham;
use App\Support\TraCuu;
use App\Support\TrangThaiDonHang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminDonHangController extends Controller
{
    public function index(Request $request)
    {
        $duLieu = $request->validate([
            'tu_khoa' => ['nullable', 'string', 'max:255'],
            'trang_thai' => ['nullable', 'string', Rule::in(array_keys(TrangThaiDonHang::TEN))],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [
            'tu_khoa.*' => 'Nhập từ khóa không quá 255 ký tự.',
            'trang_thai.*' => 'Chọn trạng thái đơn hàng trong danh sách.',
            'page.*' => 'Số trang không hợp lệ.',
        ]);

        $tuKhoa = trim($duLieu['tu_khoa'] ?? '');
        $trangThai = $duLieu['trang_thai'] ?? null;
        $query = TraCuu::donHang($tuKhoa);
        if ($trangThai) {
            $query->where('trang_thai', $trangThai);
        }

        $danhSachDonHang = $query->orderByDesc('id')->paginate(10)
            ->appends($request->only('tu_khoa', 'trang_thai'));

        return view('admin.don-hang.index', [
            'danhSachDonHang' => $danhSachDonHang,
            'tuKhoa' => $tuKhoa,
            'trangThai' => $trangThai,
            'tenTrangThai' => TrangThaiDonHang::TEN,
        ]);
    }

    public function show(int $id)
    {
        $donHang = DonHang::with('chiTiet.sanPham')->findOrFail($id);
        $chuDon = $donHang->user_id === null
            ? null
            : TraCuu::khachHang()->find($donHang->user_id, ['id', 'name']);

        return view('admin.don-hang.show', [
            'donHang' => $donHang,
            'chuDon' => $chuDon,
            'tenTrangThai' => TrangThaiDonHang::TEN,
            'tiepTheo' => TrangThaiDonHang::CHUYEN[$donHang->trang_thai] ?? [],
        ]);
    }

    public function capNhat(Request $request, int $id)
    {
        $duLieu = $request->validate([
            'trang_thai_cu' => ['required', 'string', Rule::in(array_keys(TrangThaiDonHang::TEN))],
            'trang_thai' => ['required', 'string', Rule::in(array_keys(TrangThaiDonHang::TEN))],
        ], [
            'trang_thai.required' => 'Hãy chọn trạng thái mới.',
            'trang_thai.in' => 'Trạng thái không hợp lệ.',
            'trang_thai_cu.required' => 'Vui lòng tải lại trang đơn hàng.',
            'trang_thai_cu.in' => 'Vui lòng tải lại trang đơn hàng.',
        ]);

        $cu = $duLieu['trang_thai_cu'];
        $moi = $duLieu['trang_thai'];

        if (!in_array($moi, TrangThaiDonHang::CHUYEN[$cu], true)) {
            throw ValidationException::withMessages([
                'trang_thai' => 'Không thể chuyển sang trạng thái này.',
            ]);
        }

        $donHang = DonHang::findOrFail($id);

        DB::transaction(function () use ($donHang, $cu, $moi) {
            // So sánh và ghi cùng lúc. Form cũ hoặc gửi hai lần sẽ không khớp.
            $soDong = DonHang::whereKey($donHang->id)
                ->where('trang_thai', $cu)
                ->update([
                    'trang_thai' => $moi,
                    'hoan_thanh_luc' => $moi === 'hoan_thanh' ? now() : null,
                ]);

            if ($soDong !== 1) {
                throw ValidationException::withMessages([
                    'trang_thai' => 'Đơn đã thay đổi. Hãy kiểm tra lại trạng thái hiện tại.',
                ]);
            }

            // Kho đã được trừ lúc đặt hàng. Chỉ hoàn lại khi hủy thành công.
            if ($moi === 'da_huy') {
                $cacDong = $donHang->chiTiet()->orderBy('san_pham_id')->get();
                foreach ($cacDong as $dong) {
                    $daHoan = SanPham::whereKey($dong->san_pham_id)
                        ->increment('tonkho', $dong->so_luong);

                    if ($daHoan !== 1) {
                        throw ValidationException::withMessages([
                            'trang_thai' => 'Không thể hoàn đủ hàng vào kho. Đơn vẫn giữ trạng thái cũ.',
                        ]);
                    }
                }
            }
        });

        $thongBao = $moi === 'da_huy'
            ? "Đã hủy đơn #{$id} và hoàn hàng vào kho."
            : "Đã cập nhật đơn #{$id}.";

        return redirect()->route('admin.don-hang.show', $id)->with('thong_bao', $thongBao);
    }
}

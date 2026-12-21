<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\DonHang;
use App\Models\ChiTietDonHang;
use App\Support\GiaThanhVien;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GioHangController extends Controller
{
    public function index()
    {
        $gioHang = session()->get('gio_hang', []);
        $danhSachSanPham = SanPham::whereIn('id', array_keys($gioHang))->get();

        $bangGia = GiaThanhVien::cho(Auth::user());

        return view('gio-hang', [
            'bangGia' => $bangGia,
            'tinhTien' => $bangGia->tinhGio($danhSachSanPham, $gioHang),
            'gioHang' => $gioHang,
            'danhSachSanPham' => $danhSachSanPham,
        ]);
    }
    public function them($id)
    {
        $sanPham = SanPham::findOrFail($id);

        $duLieu = request()->validate([
            'so_luong' => ['required', 'integer', 'min:1'],
        ]);
        $soLuongThem = (int) $duLieu['so_luong'];

        $gioHang = session()->get('gio_hang', []);
        $soDangCo = $gioHang[$sanPham->id] ?? 0;
        $tongSauKhiThem = $soDangCo + $soLuongThem;

        if ($tongSauKhiThem > $sanPham->tonkho) {
            return back()
                ->withErrors(['so_luong' => 'Số đôi trong giỏ cộng với số muốn thêm vượt tồn kho.'])
                ->withInput();
        }

        $gioHang[$sanPham->id] = $tongSauKhiThem;
        session()->put('gio_hang', $gioHang);

        return redirect('/gio-hang');
    }
    public function xoa($id)
    {
        $gioHang = session()->get('gio_hang', []);
        unset($gioHang[$id]);
        session()->put('gio_hang', $gioHang);

        return redirect('/gio-hang');
    }
    public function capNhat($id)
    {
        $gioHang = session()->get('gio_hang', []);
        abort_unless(isset($gioHang[$id]), 404);

        $sanPham = SanPham::findOrFail($id);

        $duLieu = request()->validate([
            'so_luong' => ['required', 'integer', 'min:1', 'max:' . $sanPham->tonkho],
        ], [
            'so_luong.max' => 'Số lượng vượt tồn kho.',
        ]);

        $gioHang[$id] = (int) $duLieu['so_luong'];
        session()->put('gio_hang', $gioHang);

        return redirect('/gio-hang');
    }
    public function xacNhan()
    {
        $gioHang = session()->get('gio_hang', []);
        $danhSachSanPham = SanPham::whereIn('id', array_keys($gioHang))->get();

        if ($danhSachSanPham->isEmpty()) {
            return redirect('/gio-hang');
        }

        $bangGia = GiaThanhVien::cho(Auth::user());

        return view('dat-hang', [
            'bangGia' => $bangGia,
            'tinhTien' => $bangGia->tinhGio($danhSachSanPham, $gioHang),
            'gioHang' => $gioHang,
            'danhSachSanPham' => $danhSachSanPham,
        ]);
    }
    public function datHang(Request $request)
    {
        $duLieu = $request->validate([
            'ho_ten' => ['required', 'string', 'max:100'],
            'dien_thoai' => ['required', 'regex:/^[0-9]{10}$/'],
            'dia_chi' => ['required', 'string', 'max:255'],
        ], [
            'ho_ten.required' => 'Vui lòng nhập họ tên.',
            'dien_thoai.required' => 'Vui lòng nhập số điện thoại.',
            'dien_thoai.regex' => 'Vui lòng nhập đúng 10 chữ số.',
            'dia_chi.required' => 'Vui lòng nhập địa chỉ nhận hàng.',
        ]);
        $gioHang = $request->session()->get('gio_hang', []);

        if (empty($gioHang)) {
            return redirect('/gio-hang');
        }

        $donHang = DB::transaction(function () use ($request, $duLieu, $gioHang) {
            // Tính lại từ tài khoản, giỏ hàng trong phiên và giá trong cơ sở dữ liệu.
            $bangGia = GiaThanhVien::cho($request->user());
            $cacMau = SanPham::whereIn('id', array_keys($gioHang))
                ->orderBy('id')->lockForUpdate()->get();

            if ($cacMau->count() !== count($gioHang)) {
                throw ValidationException::withMessages([
                    'gio_hang' => 'Một sản phẩm trong giỏ không còn tồn tại.',
                ]);
            }
            foreach ($cacMau as $mau) {
                $soDoi = $gioHang[$mau->id] ?? null;
                if (!is_int($soDoi) || $soDoi < 1 || $soDoi > $mau->tonkho) {
                    throw ValidationException::withMessages([
                        'gio_hang' => "Kiểm tra lại số đôi của mẫu {$mau->ten} trong giỏ hàng.",
                    ]);
                }
            }

            $tinhTien = $bangGia->tinhGio($cacMau, $gioHang);
            // Biểu mẫu mới gửi kèm báo giá để phát hiện trang cũ. Không dùng nó để tính tiền.
            if ($request->has('bao_gia') && $request->input('bao_gia') !== $tinhTien['baoGia']) {
                throw ValidationException::withMessages([
                    'gio_hang' => 'Giá hoặc giỏ hàng đã thay đổi. Vui lòng xem lại tổng tiền rồi xác nhận.',
                ]);
            }

            $donHang = new DonHang();
            $donHang->user_id = Auth::id();
            $donHang->ho_ten = $duLieu['ho_ten'];
            $donHang->dien_thoai = $duLieu['dien_thoai'];
            $donHang->dia_chi = $duLieu['dia_chi'];
            $donHang->phan_tram_thanh_vien = $bangGia->phanTram;
            $donHang->giam_thanh_vien = $tinhTien['giam'];
            $donHang->tong_tien = $tinhTien['tongTien'];
            $donHang->save();

            foreach ($cacMau as $sanPham) {
                $id = $sanPham->id;
                $soLuong = $gioHang[$id];

                $soDongDaTru = SanPham::whereKey($id)
                    ->where('tonkho', '>=', $soLuong)
                    ->decrement('tonkho', $soLuong);

                if ($soDongDaTru === 0) {
                    throw ValidationException::withMessages([
                        'gio_hang' => "Mẫu {$sanPham->ten} không còn đủ số đôi bạn đặt.",
                    ]);
                }

                $chiTiet = new ChiTietDonHang();
                $chiTiet->san_pham_id = $sanPham->id;
                $chiTiet->so_luong = $soLuong;
                $chiTiet->don_gia = $tinhTien['donGia'][$id];
                $donHang->chiTiet()->save($chiTiet);
            }

            return $donHang;
        });
        if (Auth::guest()) {
            $danhSachId = (array) $request->session()->get('don_hang_ids', []);
            $danhSachId[] = $donHang->id;

            $request->session()->put('don_hang_ids', $danhSachId);
        }

        $request->session()->forget('gio_hang');

        return redirect('/gio-hang')->with(
            'thong_bao',
            "Đặt hàng thành công. Mã đơn của bạn là #{$donHang->id}."
        );
    }
    public function lichSu()
    {
        $query = DonHang::query();

        if (Auth::check()) {
            $query->where('user_id', Auth::id());
        } else {
            $danhSachId = (array) session()->get('don_hang_ids', []);

            $query->whereNull('user_id')
                ->whereIn('id', $danhSachId);
        }

        $danhSachDonHang = $query
            ->orderBy('id', 'desc')
            ->get();

        return view('lich-su-don-hang', [
            'danhSachDonHang' => $danhSachDonHang
        ]);
    }
    public function chiTietDonHang($id)
    {
        $query = DonHang::query();

        if (Auth::check()) {
            $query->where('user_id', Auth::id());
        } else {
            $danhSachId = (array) session()->get('don_hang_ids', []);

            $query->whereNull('user_id')
                ->whereIn('id', $danhSachId);
        }

        $donHang = $query
            ->with('chiTiet.sanPham')
            ->findOrFail($id);

        return view('chi-tiet-don-hang', [
            'donHang' => $donHang
        ]);
    }
}

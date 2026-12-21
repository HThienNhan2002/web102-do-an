<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\DonHang;
use App\Models\ChiTietDonHang;
use App\Support\GiaThanhVien;
use App\Support\MaGiamGia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GioHangController extends Controller
{
    // Dùng cùng cách tính cho giỏ, trang xác nhận và giao dịch ghi đơn.
    private function tinhTien(GiaThanhVien $bangGia, iterable $cacMau, array $gioHang, bool $khoa = false): array
    {
        return MaGiamGia::tinh(
            $bangGia->tinhGio($cacMau, $gioHang),
            session('ma_giam_gia'),
            (bool) Auth::user()?->is_admin,
            $khoa,
        );
    }

    private function sauKhiSuaMa(Request $request)
    {
        if ($request->input('trang_ma') === 'dat-hang') {
            // Chỉ giữ lại ba trường người nhận. Không tin giá hoặc địa chỉ chuyển hướng do trình duyệt gửi.
            return redirect('/dat-hang#ma-giam-gia')
                ->withInput($request->only(['ho_ten', 'dien_thoai', 'dia_chi']))
                ->with('vua_sua_ma', true);
        }

        return redirect('/gio-hang#ma-giam-gia');
    }

    public function apDungMa(Request $request)
    {
        $gioHang = $request->session()->get('gio_hang', []);
        if (empty($gioHang)) {
            return redirect('/gio-hang')->with('thong_bao', 'Thêm sản phẩm trước khi nhập mã.');
        }

        $ma = MaGiamGia::chuanHoa($request->input('ma_nhap'));
        $cacMau = SanPham::whereIn('id', array_keys($gioHang))->get();
        $duHang = $cacMau->count() === count($gioHang) && $cacMau->every(function ($mau) use ($gioHang) {
            $soDoi = $gioHang[$mau->id] ?? null;
            return is_int($soDoi) && $soDoi > 0 && $soDoi <= $mau->tonkho;
        });
        if (!$duHang) {
            return $this->sauKhiSuaMa($request)->with('loi_ma', 'Cập nhật số đôi trong giỏ trước khi áp dụng mã.');
        }

        $bangGia = GiaThanhVien::cho($request->user());
        $tien = MaGiamGia::tinh(
            $bangGia->tinhGio($cacMau, $gioHang),
            $ma,
            (bool) $request->user()?->is_admin,
        );
        $troVe = $this->sauKhiSuaMa($request);
        if ($tien['loiMa'] !== null) {
            return $troVe->with('loi_ma', $tien['loiMa'])
                ->with('ma_vua_nhap', preg_match(MaGiamGia::DINH_DANG, $ma) ? $ma : '');
        }

        // Lưu một mã duy nhất, không lưu sẵn số tiền giảm.
        $request->session()->put('ma_giam_gia', $ma);

        return $troVe;
    }

    public function boMa(Request $request)
    {
        $request->session()->forget('ma_giam_gia');

        return $this->sauKhiSuaMa($request)->with('da_bo_ma', true);
    }

    public function index()
    {
        $gioHang = session()->get('gio_hang', []);
        $danhSachSanPham = SanPham::whereIn('id', array_keys($gioHang))->get();

        $bangGia = GiaThanhVien::cho(Auth::user());

        return view('gio-hang', [
            'bangGia' => $bangGia,
            'tinhTien' => $this->tinhTien($bangGia, $danhSachSanPham, $gioHang),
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

        if (empty($gioHang)) {
            session()->forget('ma_giam_gia');
        }
        $gioHang[$sanPham->id] = $tongSauKhiThem;
        session()->put('gio_hang', $gioHang);

        return redirect('/gio-hang');
    }

    public function xoa($id)
    {
        $gioHang = session()->get('gio_hang', []);
        unset($gioHang[$id]);
        if (empty($gioHang)) {
            session()->forget('ma_giam_gia');
        }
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
            'tinhTien' => $this->tinhTien($bangGia, $danhSachSanPham, $gioHang),
            'gioHang' => $gioHang,
            'danhSachSanPham' => $danhSachSanPham,
        ]);
    }

    public function datHang(Request $request)
    {
        if ($request->filled('ma_nhap')) {
            return redirect('/dat-hang#ma-giam-gia')
                ->withInput($request->only(['ho_ten', 'dien_thoai', 'dia_chi', 'ma_nhap']))
                ->with('loi_ma', 'Chọn “Áp dụng” để kiểm tra mã hoặc xóa mã vừa nhập trước khi đặt.');
        }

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

            $tinhTien = $this->tinhTien($bangGia, $cacMau, $gioHang, true);
            if ($tinhTien['loiMa'] !== null) {
                throw ValidationException::withMessages([
                    'gio_hang' => 'Mã không còn hợp lệ. Kiểm tra giỏ hàng hoặc bỏ mã trước khi đặt.',
                ]);
            }
            // Biểu mẫu mới gửi kèm báo giá để phát hiện trang cũ. Không dùng nó để tính tiền.
            $canDoiChieu = $request->has('bao_gia') || $tinhTien['maGiamGia'] !== null;
            if ($canDoiChieu && $request->input('bao_gia') !== $tinhTien['baoGia']) {
                throw ValidationException::withMessages([
                    'gio_hang' => 'Giá, mã giảm giá hoặc giỏ hàng đã thay đổi. Vui lòng xem lại tổng tiền rồi xác nhận.',
                ]);
            }

            $donHang = new DonHang();
            $donHang->user_id = Auth::id();
            $donHang->ho_ten = $duLieu['ho_ten'];
            $donHang->dien_thoai = $duLieu['dien_thoai'];
            $donHang->dia_chi = $duLieu['dia_chi'];
            $donHang->phan_tram_thanh_vien = $bangGia->phanTram;
            $donHang->giam_thanh_vien = $tinhTien['giam'];
            $donHang->ma_giam_gia = $tinhTien['maGiamGia'];
            $donHang->giam_theo_ma = $tinhTien['giamTheoMa'];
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

        $request->session()->forget(['gio_hang', 'ma_giam_gia']);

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

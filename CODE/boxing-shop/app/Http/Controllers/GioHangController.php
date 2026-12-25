<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\DonHang;
use App\Models\ChiTietDonHang;
use App\Support\GiaThanhVien;
use App\Support\MaGiamGia;
use App\Support\ThanhToan;
use App\Support\TrungBay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GioHangController extends Controller
{
    private const MAU_DA_XOA = 'Đã bỏ mẫu không còn trong cửa hàng. Vui lòng kiểm tra lại giỏ hàng.';

    // Giữ các trường khách đang nhập khi áp dụng hoặc bỏ mã. Báo giá sẽ được tính lại.
    private const TRUONG_DAT_HANG = ['ho_ten', 'dien_thoai', 'dia_chi', 'phuong_thuc', 'ket_qua_mo_phong'];

    // Dùng cùng cách tính cho giỏ, trang xác nhận và giao dịch ghi đơn.
    private function tinhTien(GiaThanhVien $bangGia, iterable $cacMau, array $gioHang, bool $khoa = false): array
    {
        $tien = MaGiamGia::tinh(
            $bangGia->tinhGio($cacMau, $gioHang),
            session('ma_giam_gia'),
            (bool) Auth::user()?->is_admin,
            $khoa,
        );

        return ThanhToan::tinh($tien);
    }

    private function sauKhiSuaMa(Request $request)
    {
        if ($request->input('trang_ma') === 'dat-hang') {
            return redirect('/dat-hang#ma-giam-gia')
                ->withInput($request->only(self::TRUONG_DAT_HANG))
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
        $cacMau = TrungBay::dangBan()->whereIn('san_phams.id', array_keys($gioHang))->get();
        $duHang = $cacMau->count() === count($gioHang) && $cacMau->every(function ($mau) use ($gioHang) {
            $soDoi = $gioHang[$mau->id] ?? null;
            return is_int($soDoi) && $soDoi > 0 && $soDoi <= $mau->tonkho;
        });
        if (!$duHang) {
            return $this->sauKhiSuaMa($request)->with('loi_ma', 'Kiểm tra mẫu tạm ngừng bán và số đôi trong giỏ trước khi áp dụng mã.');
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

    private function docGioHang(): array
    {
        $gioHang = session()->get('gio_hang', []);
        // Mẫu tạm ẩn hoặc hết hàng vẫn còn trong bảng. Giữ lại để khách tự xóa.
        $cacMau = TrungBay::tatCa()->whereIn('san_phams.id', array_keys($gioHang))->get();
        $conLai = array_intersect_key($gioHang, array_flip($cacMau->modelKeys()));
        $coMauDaXoa = $gioHang !== $conLai;

        if ($coMauDaXoa) {
            session()->put('gio_hang', $conLai);
            if (empty($conLai)) {
                session()->forget('ma_giam_gia');
            }
        }

        return [$conLai, $cacMau, $coMauDaXoa];
    }

    public function index()
    {
        [$gioHang, $danhSachSanPham, $coMauDaXoa] = $this->docGioHang();
        if ($coMauDaXoa) {
            session()->now('thong_bao', self::MAU_DA_XOA);
        }

        $bangGia = GiaThanhVien::cho(Auth::user());

        // Chỉ hiện xác nhận một lần, trong đúng tài khoản hoặc phiên của khách vãng lai.
        $donVuaDat = null;
        if (empty($gioHang) && session()->has('don_vua_dat')) {
            $donVuaDat = $this->donCuaKhach()->find(session('don_vua_dat'));
        }

        return view('gio-hang', [
            'donVuaDat' => $donVuaDat,
            'bangGia' => $bangGia,
            'tinhTien' => $this->tinhTien($bangGia, $danhSachSanPham, $gioHang),
            'gioHang' => $gioHang,
            'danhSachSanPham' => $danhSachSanPham,
        ]);
    }

    public function them($id)
    {
        $sanPham = TrungBay::dangBan()->where('san_phams.id', $id)->firstOrFail();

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

        $sanPham = TrungBay::dangBan()->where('san_phams.id', $id)->firstOrFail();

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
        [$gioHang, $danhSachSanPham, $coMauDaXoa] = $this->docGioHang();
        if ($coMauDaXoa) {
            return redirect('/gio-hang')->with('thong_bao', self::MAU_DA_XOA);
        }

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
                ->withInput($request->only([...self::TRUONG_DAT_HANG, 'ma_nhap']))
                ->with('loi_ma', 'Chọn “Áp dụng” để kiểm tra mã hoặc xóa mã vừa nhập trước khi đặt.');
        }

        $duLieu = $request->validate([
            'ho_ten' => ['required', 'string', 'max:100'],
            'dien_thoai' => ['required', 'regex:/^[0-9]{10}$/'],
            'dia_chi' => ['required', 'string', 'max:255'],
            'phuong_thuc' => ['bail', 'required_with:ket_qua_mo_phong', 'filled', 'string', 'in:cod,mo_phong'],
            'ket_qua_mo_phong' => [
                'exclude_unless:phuong_thuc,mo_phong', 'bail', 'required', 'string', 'in:thanh_cong,tu_choi',
            ],
        ], [
            'ho_ten.required' => 'Vui lòng nhập họ tên.',
            'dien_thoai.required' => 'Vui lòng nhập số điện thoại.',
            'dien_thoai.regex' => 'Vui lòng nhập đúng 10 chữ số.',
            'dia_chi.required' => 'Vui lòng nhập địa chỉ nhận hàng.',
            'phuong_thuc.*' => 'Vui lòng chọn phương thức thanh toán hợp lệ.',
            'ket_qua_mo_phong.*' => 'Hãy chọn kết quả mô phỏng hợp lệ.',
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
            if (TrungBay::coMauTamAn(array_keys($gioHang))) {
                throw ValidationException::withMessages([
                    'gio_hang' => 'Có mẫu đã tạm ngừng bán. Hãy quay lại giỏ hàng và xóa mẫu này trước khi đặt.',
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
            $canDoiChieu = $request->has('bao_gia') || $request->has('phuong_thuc')
                || $tinhTien['maGiamGia'] !== null;
            if ($canDoiChieu && $request->input('bao_gia') !== $tinhTien['baoGia']) {
                throw ValidationException::withMessages([
                    'gio_hang' => 'Giá, phí giao hàng, mã giảm giá hoặc giỏ hàng đã thay đổi. Vui lòng xem lại tổng tiền rồi xác nhận.',
                ]);
            }

            // Nếu mô phỏng thất bại thì chưa ghi đơn, chưa trừ kho và chưa xóa giỏ.
            $phuongThuc = ThanhToan::xacNhan($duLieu);
            $donHang = new DonHang();
            $donHang->user_id = Auth::id();
            $donHang->ho_ten = $duLieu['ho_ten'];
            $donHang->dien_thoai = $duLieu['dien_thoai'];
            $donHang->dia_chi = $duLieu['dia_chi'];
            $donHang->phan_tram_thanh_vien = $bangGia->phanTram;
            $donHang->giam_thanh_vien = $tinhTien['giam'];
            $donHang->ma_giam_gia = $tinhTien['maGiamGia'];
            $donHang->giam_theo_ma = $tinhTien['giamTheoMa'];
            // Thống kê chỉ cộng tiền hàng sau giảm. Phí giao hàng được lưu riêng.
            $donHang->tong_tien = $tinhTien['tongTien'];
            $donHang->phi_giao_hang = $tinhTien['phiGiaoHang'];
            $donHang->phuong_thuc_thanh_toan = $phuongThuc;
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

        return redirect('/gio-hang')->with('don_vua_dat', $donHang->id);
    }

    private function donCuaKhach(): Builder
    {
        $query = DonHang::query();
        if (Auth::check()) {
            return $query->where('user_id', Auth::id());
        }

        return $query->whereNull('user_id')
            ->whereIn('id', (array) session('don_hang_ids', []));
    }

    public function lichSu()
    {
        $danhSachDonHang = $this->donCuaKhach()->orderByDesc('id')->get();

        return view('lich-su-don-hang', [
            'danhSachDonHang' => $danhSachDonHang,
        ]);
    }

    public function chiTietDonHang($id)
    {
        $donHang = $this->donCuaKhach()->with('chiTiet.sanPham')->findOrFail($id);

        return view('chi-tiet-don-hang', [
            'donHang' => $donHang,
        ]);
    }
}

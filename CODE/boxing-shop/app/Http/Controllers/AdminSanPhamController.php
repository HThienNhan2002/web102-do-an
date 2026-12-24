<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Models\ChiTietDonHang;
use App\Support\TrungBay;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class AdminSanPhamController extends Controller
{
    public function index(Request $request)
    {
        $boLoc = $request->validate([
            'tu_khoa' => ['nullable', 'string', 'max:255'],
            'loc' => ['nullable', 'string', 'in:con,het,an'],
        ], [
            'tu_khoa.*' => 'Nhập từ khóa không quá 255 ký tự.',
            'loc.*' => 'Chọn trạng thái có trong danh sách.',
        ]);
        $tuKhoa = trim($boLoc['tu_khoa'] ?? '');
        $loc = $boLoc['loc'] ?? '';

        // Một truy vấn cho cả danh sách. Mẫu đã bán chỉ được ẩn, không được xóa.
        $tatCa = TrungBay::tatCa()
            ->selectRaw('EXISTS (SELECT 1 FROM chi_tiet_don_hangs AS ct
                WHERE ct.san_pham_id = san_phams.id) AS da_co_don')
            ->orderByDesc('san_phams.id')->get();

        // Cửa hàng có ít mẫu. Lọc trên cùng tập dữ liệu để giữ đúng số đếm.
        $chuanHoa = static fn (string $s) => Str::ascii(Str::lower(Str::squish($s)));
        $tim = $chuanHoa($tuKhoa);
        $danhSachSanPham = $tatCa->filter(function (SanPham $sp) use ($loc, $tim, $tuKhoa, $chuanHoa) {
            $trangThai = !$sp->dang_ban ? 'an' : ($sp->tonkho > 0 ? 'con' : 'het');
            if ($loc !== '' && $trangThai !== $loc) {
                return false;
            }
            if ($tuKhoa === '') {
                return true;
            }

            $noiDung = "{$sp->ten} {$sp->mau} {$sp->oz} oz {$sp->ten_danh_muc}";

            return $tim !== '' && str_contains($chuanHoa($noiDung), $tim);
        })->values();

        return view('admin.san-pham.index', [
            'danhSachSanPham' => $danhSachSanPham,
            'tongSoMau' => $tatCa->count(),
            'tuKhoa' => $tuKhoa,
            'loc' => $loc,
        ]);
    }

    public function create()
    {
        return view('admin.san-pham.form', [
            'sanPham' => new SanPham()
        ]);
    }

    public function store(Request $request)
    {
        $sanPham = new SanPham();

        $this->luuSanPham($request, $sanPham);

        return redirect()->route('admin.san-pham.index')
            ->with('thong_bao', 'Thêm sản phẩm thành công.');
    }

    public function edit(SanPham $sanPham)
    {
        return view('admin.san-pham.form', [
            'sanPham' => $sanPham
        ]);
    }

    public function update(Request $request, SanPham $sanPham)
    {
        $this->luuSanPham($request, $sanPham);

        return redirect()->route('admin.san-pham.index')
            ->with('thong_bao', 'Cập nhật thành công.');
    }

    public function destroy(SanPham $sanPham)
    {
        $daCoDonHang = ChiTietDonHang::where(
            'san_pham_id',
            $sanPham->id
        )->exists();

        if ($daCoDonHang) {
            return back()->with(
                'loi',
                'Sản phẩm đã có trong đơn hàng nên không thể xóa.'
            );
        }

        $hinhAnh = $sanPham->hinh_anh;

        if ($sanPham->delete() && $hinhAnh) {
            Storage::disk('public')->delete($hinhAnh);
        }

        return redirect()->route('admin.san-pham.index')
            ->with('thong_bao', 'Xóa sản phẩm thành công.');
    }

    private function luuSanPham(Request $request, SanPham $sanPham)
    {
        $duLieu = $request->validate([
            'ten' => ['required', 'string', 'max:255'],
            'oz' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('san_phams', 'oz')->ignore($sanPham),
            ],
            'mau' => ['required', 'string', 'max:100'],
            'gia' => ['required', 'integer', 'min:1'],
            'tonkho' => ['required', 'integer', 'min:0'],
            'hinh_anh' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'ten.required' => 'Vui lòng nhập tên sản phẩm.',
            'ten.string' => 'Tên sản phẩm phải là văn bản.',
            'ten.max' => 'Tên sản phẩm tối đa 255 ký tự.',
            'oz.required' => 'Nhập số oz cho mẫu găng.',
            'oz.integer' => 'Số oz phải là số nguyên.',
            'oz.unique' => 'Kích thước OZ đã tồn tại.',
            'oz.min' => 'OZ phải lớn hơn 0.',
            'mau.required' => 'Vui lòng nhập màu sắc.',
            'mau.string' => 'Màu sắc phải là văn bản.',
            'mau.max' => 'Màu sắc tối đa 100 ký tự.',
            'gia.required' => 'Vui lòng nhập giá bán.',
            'gia.integer' => 'Nhập giá bằng số nguyên, không dùng dấu phân cách.',
            'tonkho.required' => 'Nhập số đôi trong kho.',
            'tonkho.integer' => 'Số đôi phải là số nguyên.',
            'hinh_anh.image' => 'Chọn một tệp hình ảnh hợp lệ.',
            'hinh_anh.mimes' => 'Ảnh phải có định dạng JPG, PNG hoặc WebP.',
            'hinh_anh.max' => 'Dung lượng ảnh tối đa 2 MB.',
            'hinh_anh.uploaded' => 'Không thể tải ảnh lên. Kiểm tra dung lượng và chọn lại ảnh.',
            'gia.min' => 'Giá phải lớn hơn 0.',
            'tonkho.min' => 'Tồn kho không được âm.',
        ]);

        $sanPham->ten = $duLieu['ten'];
        $sanPham->oz = $duLieu['oz'];
        $sanPham->mau = $duLieu['mau'];
        $sanPham->gia = $duLieu['gia'];
        $sanPham->tonkho = $duLieu['tonkho'];

        $anhCu = $sanPham->hinh_anh;
        $anhMoi = null;

        if ($request->hasFile('hinh_anh')) {
            $anhMoi = $request->file('hinh_anh')
                ->store('san-pham', 'public');

            if (!$anhMoi) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'hinh_anh' => 'Không thể lưu hình ảnh.',
                ]);
            }

            $sanPham->hinh_anh = $anhMoi;
        }

        try {
            $sanPham->saveOrFail();
        } catch (\Throwable $e) {
            if ($anhMoi) {
                Storage::disk('public')->delete($anhMoi);
            }

            throw $e;
        }

        if ($anhMoi && $anhCu) {
            Storage::disk('public')->delete($anhCu);
        }
    }
}

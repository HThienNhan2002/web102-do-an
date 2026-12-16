<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Models\ChiTietDonHang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class AdminSanPhamController extends Controller
{
    public function index()
    {
        $danhSachSanPham = SanPham::orderBy('id', 'desc')->get();

        return view('admin.san-pham.index', [
            'danhSachSanPham' => $danhSachSanPham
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
            'oz.unique' => 'Kích thước OZ đã tồn tại.',
            'oz.min' => 'OZ phải lớn hơn 0.',
            'mau.required' => 'Vui lòng nhập màu sắc.',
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
<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Support\TrungBay;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminDanhMucController extends Controller
{
    public function index()
    {
        $danhMucs = DB::table('danh_mucs')->orderBy('id')->get();
        $cacMau = TrungBay::tatCa()->orderBy('san_phams.oz')->orderBy('san_phams.id')->get();
        $soMau = $cacMau->whereNotNull('danh_muc_id')->countBy(fn ($mau) => (int) $mau->danh_muc_id);

        return view('admin.danh-muc', compact('danhMucs', 'cacMau', 'soMau'));
    }

    public function tao(Request $request)
    {
        $this->luuTen($request);

        return redirect()->route('admin.danh-muc.index')->with('thong_bao', 'Đã tạo danh mục.');
    }

    public function doiTen(Request $request, int $id)
    {
        abort_unless(DB::table('danh_mucs')->where('id', $id)->exists(), 404);
        $this->luuTen($request, $id);

        return redirect()->route('admin.danh-muc.index')->with('thong_bao', 'Đã đổi tên danh mục.');
    }

    private function luuTen(Request $request, ?int $id = null): void
    {
        $ten = $request->input('ten');
        $request->merge(['ten' => is_string($ten) ? Str::squish($ten) : '']);
        $duLieu = $request->validate([
            'ten' => ['bail', 'required', 'string', 'min:2', 'max:60', 'regex:/[\p{L}\p{N}]/u'],
        ], [
            'ten.*' => 'Tên danh mục cần từ 2 đến 60 ký tự và có ít nhất một chữ cái hoặc chữ số.',
        ]);

        $duLieu['ten_chuan'] = TrungBay::chuanTen($duLieu['ten']);
        if (in_array($duLieu['ten_chuan'], ['tất cả', 'chưa phân loại'], true)) {
            throw ValidationException::withMessages(['ten' => 'Tên này đã được dùng cho bộ lọc. Hãy chọn tên khác.']);
        }

        // Ràng buộc duy nhất trong cơ sở dữ liệu cũng chặn hai lượt tạo trùng nhau.
        try {
            if ($id === null) {
                DB::table('danh_mucs')->insert($duLieu);
            } else {
                DB::table('danh_mucs')->where('id', $id)->update($duLieu);
            }
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['ten' => 'Tên danh mục đã tồn tại.']);
        }
    }

    public function xoa(int $id)
    {
        DB::transaction(function () use ($id) {
            $danhMuc = DB::table('danh_mucs')->where('id', $id)->lockForUpdate()->first();
            abort_unless($danhMuc, 404);
            if (DB::table('trung_bay_san_phams')->where('danh_muc_id', $id)->exists()) {
                throw ValidationException::withMessages([
                    'danh_muc_id' => 'Danh mục còn sản phẩm. Hãy chuyển hoặc bỏ phân loại các mẫu trước khi xóa.',
                ]);
            }
            DB::table('danh_mucs')->where('id', $id)->delete();
        });

        return redirect()->route('admin.danh-muc.index')->with('thong_bao', 'Đã xóa danh mục trống.');
    }

    public function luuSanPham(Request $request, int $id)
    {
        $duLieu = $request->validate([
            'danh_muc_id' => ['present', 'nullable', 'integer', 'min:1'],
            'mo_ta' => ['present', 'nullable', 'string', 'max:1000'],
            'dang_ban' => ['required', 'boolean'],
        ], [
            'danh_muc_id.*' => 'Chọn danh mục hoặc chọn Chưa phân loại.',
            'mo_ta.*' => 'Mô tả sản phẩm dài tối đa 1.000 ký tự.',
            'dang_ban.*' => 'Chọn Đang bán hoặc Tạm ẩn.',
        ]);

        DB::transaction(function () use ($id, $duLieu) {
            SanPham::whereKey($id)->lockForUpdate()->firstOrFail();
            $maDanhMuc = $duLieu['danh_muc_id'];
            if ($maDanhMuc !== null) {
                $danhMuc = DB::table('danh_mucs')->where('id', $maDanhMuc)->lockForUpdate()->first();
                if (!$danhMuc) {
                    throw ValidationException::withMessages(['danh_muc_id' => 'Danh mục không tồn tại. Hãy chọn lại.']);
                }
            }

            // Chỉ nhận ba trường trưng bày. Giá, ảnh và tồn kho được sửa ở Quản lý sản phẩm.
            DB::table('trung_bay_san_phams')->upsert([[
                'san_pham_id' => $id,
                'danh_muc_id' => $maDanhMuc,
                'mo_ta' => $duLieu['mo_ta'],
                'dang_ban' => (bool) $duLieu['dang_ban'],
            ]], ['san_pham_id'], ['danh_muc_id', 'mo_ta', 'dang_ban']);
        });

        return redirect()->route('admin.danh-muc.index')
            ->with('thong_bao', 'Đã lưu thông tin hiển thị của mẫu #'.$id.'.');
    }
}

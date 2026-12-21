<?php

namespace App\Http\Controllers;

use App\Support\MaGiamGia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminMaGiamGiaController extends Controller
{
    public function index(Request $request)
    {
        $danhSach = DB::table('ma_giam_gias')->orderByDesc('id')->get();
        $dangSua = null;
        if ($request->has('sua')) {
            $id = $request->query('sua');
            abort_unless(is_string($id) && ctype_digit($id), 404);
            $dangSua = $danhSach->firstWhere('id', (int) $id);
            abort_unless($dangSua, 404);
        }

        return view('admin.ma-giam-gia', compact('danhSach', 'dangSua'));
    }

    public function tao(Request $request)
    {
        $duLieu = $this->kiemTra($request);
        DB::table('ma_giam_gias')->insert($duLieu);

        return redirect()->route('admin.ma-giam-gia.index')
            ->with('thong_bao', 'Đã tạo mã '.$duLieu['ma'].'.');
    }

    public function capNhat(Request $request, int $id)
    {
        $maCu = DB::table('ma_giam_gias')->find($id);
        abort_unless($maCu, 404);
        $duLieu = $this->kiemTra($request, $maCu->id);
        DB::table('ma_giam_gias')->where('id', $maCu->id)->update($duLieu);

        return redirect()->route('admin.ma-giam-gia.index')
            ->with('thong_bao', 'Đã cập nhật mã '.$duLieu['ma'].'.');
    }

    private function kiemTra(Request $request, ?int $id = null): array
    {
        $request->merge(['ma' => MaGiamGia::chuanHoa($request->input('ma'))]);
        $duyNhat = Rule::unique('ma_giam_gias', 'ma');
        if ($id !== null) {
            $duyNhat->ignore($id);
        }

        return $request->validate([
            'ma' => ['bail', 'required', 'regex:'.MaGiamGia::DINH_DANG, $duyNhat],
            'so_tien' => ['bail', 'required', 'integer', 'between:1,999999999'],
            'toi_thieu' => ['bail', 'required', 'integer', 'between:2,1000000000', 'gt:so_tien'],
            'hoat_dong' => ['required', 'boolean'],
        ], [
            'ma.required' => 'Vui lòng nhập mã giảm giá.',
            'ma.regex' => 'Dùng 3–20 ký tự A–Z, 0–9, gạch nối hoặc gạch dưới. Bắt đầu bằng chữ hoặc số.',
            'ma.unique' => 'Mã này đã tồn tại. Hãy chọn tên khác.',
            'so_tien.*' => 'Nhập số tiền giảm từ 1 đến 999.999.999 đồng, chỉ dùng chữ số.',
            'toi_thieu.gt' => 'Giá trị đơn tối thiểu phải lớn hơn số tiền giảm.',
            'toi_thieu.*' => 'Nhập giá trị đơn tối thiểu từ 2 đến 1.000.000.000 đồng.',
            'hoat_dong.*' => 'Chọn trạng thái đang bật hoặc đã tắt.',
        ]);
    }
}

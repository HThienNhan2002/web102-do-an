<?php

namespace App\Support;

use App\Models\SanPham;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TrungBay
{
    public static function chuanTen(string $ten): string
    {
        return Str::lower(Str::squish($ten));
    }

    // LEFT JOIN giữ lại sản phẩm cũ hoặc vừa được thêm qua Quản lý sản phẩm.
    // Nếu chưa có dòng trưng bày, mặc định sản phẩm vẫn được bán.
    public static function tatCa(): Builder
    {
        return SanPham::query()
            ->leftJoin('trung_bay_san_phams as tb', 'tb.san_pham_id', '=', 'san_phams.id')
            ->leftJoin('danh_mucs as dm', 'dm.id', '=', 'tb.danh_muc_id')
            ->select('san_phams.*', 'tb.danh_muc_id', 'tb.mo_ta', 'dm.ten as ten_danh_muc')
            ->selectRaw('COALESCE(tb.dang_ban, 1) AS dang_ban');
    }

    public static function dangBan(): Builder
    {
        return self::tatCa()->where(function (Builder $query) {
            $query->whereNull('tb.san_pham_id')->orWhere('tb.dang_ban', true);
        });
    }

    // Chỉ đưa danh mục có sản phẩm công khai lên bộ lọc. Mẫu hết hàng vẫn có thể xem.
    public static function danhMucCongKhai(): Collection
    {
        return DB::table('danh_mucs as dm')
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('trung_bay_san_phams as tb')
                    ->whereColumn('tb.danh_muc_id', 'dm.id')->where('tb.dang_ban', true);
            })
            ->orderBy('dm.id')->pluck('dm.ten', 'dm.id');
    }

    // Được gọi trong giao dịch đặt hàng sau khi đã khóa các sản phẩm theo thứ tự id.
    public static function coMauTamAn(array $cacId): bool
    {
        return DB::table('trung_bay_san_phams')->whereIn('san_pham_id', $cacId)
            ->where('dang_ban', false)->orderBy('san_pham_id')->lockForUpdate()->first() !== null;
    }
}

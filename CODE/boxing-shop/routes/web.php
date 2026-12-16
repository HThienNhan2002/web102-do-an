<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SanPhamController;
use App\Http\Controllers\GioHangController;

Route::get('/', [SanPhamController::class, 'index']);
Route::get('/gang-tay-{oz}-oz', [SanPhamController::class, 'show']);
Route::get('/gio-hang', [GioHangController::class, 'index']);
Route::post('/gio-hang/{id}', [GioHangController::class, 'them'])
    ->name('gio-hang.them');
Route::patch('/gio-hang/{id}', [GioHangController::class, 'capNhat'])
    ->name('gio-hang.cap-nhat');
Route::delete('/gio-hang/{id}', [GioHangController::class, 'xoa'])->name('gio-hang.xoa');
Route::get('/dat-hang', [GioHangController::class, 'xacNhan'])->name('dat-hang.xac-nhan');
Route::post('/dat-hang', [GioHangController::class, 'datHang'])
    ->name('dat-hang.luu')
    ->block();
Route::get('/lich-su-don-hang', [GioHangController::class, 'lichSu'])
    ->name('don-hang.lich-su');
Route::get('/lich-su-don-hang/{id}', [GioHangController::class, 'chiTietDonHang'])
    ->name('don-hang.chi-tiet');
// Route::get('/gang-tay-{oz}-oz', function ($oz) {
//     foreach (config('san_pham') as $sanPham) {
//         if ($sanPham['oz'] === (int) $oz) {
//             return view('chi-tiet', ['sanPham' => $sanPham]);
//         }
//     }

//     abort(404);
// })->whereIn('oz', ['12', '14', '16']);

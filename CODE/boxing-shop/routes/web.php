<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SanPhamController;
use App\Http\Controllers\GioHangController;
use App\Http\Controllers\TaiKhoanController;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\KiemTraAdmin;
use App\Http\Controllers\AdminSanPhamController;
require __DIR__ . '/admin-don-hang.php';
require __DIR__ . '/admin-thong-ke.php';
require __DIR__ . '/ho-so.php';
require __DIR__ . '/admin-gia-thanh-vien.php';
require __DIR__ . '/ma-giam-gia.php';
require __DIR__ . '/ma-giam-gia.php';
require __DIR__ . '/danh-muc.php';
require __DIR__ . '/admin-khach-hang.php';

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
Route::middleware('guest')->group(function () {
    Route::get('/dang-ky', [TaiKhoanController::class, 'hienThiDangKy'])
        ->name('dang-ky');

    Route::post('/dang-ky', [TaiKhoanController::class, 'dangKy'])
        ->name('dang-ky.luu');

    Route::get('/dang-nhap', [TaiKhoanController::class, 'hienThiDangNhap'])
        ->name('login');

    Route::post('/dang-nhap', [TaiKhoanController::class, 'dangNhap'])
        ->middleware('throttle:5,1')
        ->name('dang-nhap.xu-ly');
});

Route::post('/dang-xuat', [TaiKhoanController::class, 'dangXuat'])
    ->middleware('auth')
    ->name('dang-xuat');
Route::middleware(['auth', KiemTraAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', [AdminController::class, 'index'])
            ->name('index');

        Route::resource('san-pham', AdminSanPhamController::class)
            ->except(['show']);
    });
// Route::get('/gang-tay-{oz}-oz', function ($oz) {
//     foreach (config('san_pham') as $sanPham) {
//         if ($sanPham['oz'] === (int) $oz) {
//             return view('chi-tiet', ['sanPham' => $sanPham]);
//         }
//     }

//     abort(404);
// })->whereIn('oz', ['12', '14', '16']);

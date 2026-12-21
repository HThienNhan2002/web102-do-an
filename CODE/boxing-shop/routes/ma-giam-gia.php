<?php

use App\Http\Controllers\AdminMaGiamGiaController;
use App\Http\Controllers\GioHangController;
use App\Http\Middleware\KiemTraAdmin;
use Illuminate\Support\Facades\Route;

// Khách chưa đăng nhập cũng có thể dùng mã.
Route::post('/ma-giam-gia/ap-dung', [GioHangController::class, 'apDungMa'])
    ->name('ma-giam-gia.ap-dung')->block();
Route::post('/ma-giam-gia/bo', [GioHangController::class, 'boMa'])
    ->name('ma-giam-gia.bo')->block();

Route::middleware(['auth', KiemTraAdmin::class])
    ->prefix('admin/ma-giam-gia')
    ->name('admin.ma-giam-gia.')
    ->group(function () {
        Route::get('/', [AdminMaGiamGiaController::class, 'index'])->name('index');
        Route::post('/', [AdminMaGiamGiaController::class, 'tao'])->name('tao');
        Route::patch('/{id}', [AdminMaGiamGiaController::class, 'capNhat'])
            ->whereNumber('id')->name('cap-nhat');
    });

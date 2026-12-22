<?php

use App\Http\Controllers\AdminDanhMucController;
use App\Http\Middleware\KiemTraAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', KiemTraAdmin::class])
    ->prefix('admin/danh-muc')
    ->name('admin.danh-muc.')
    ->group(function () {
        Route::get('/', [AdminDanhMucController::class, 'index'])->name('index');
        Route::post('/', [AdminDanhMucController::class, 'tao'])->name('tao');
        Route::patch('/{id}', [AdminDanhMucController::class, 'doiTen'])->whereNumber('id')->name('doi-ten');
        Route::delete('/{id}', [AdminDanhMucController::class, 'xoa'])->whereNumber('id')->name('xoa');
        Route::patch('/san-pham/{id}', [AdminDanhMucController::class, 'luuSanPham'])
            ->whereNumber('id')->name('san-pham');
    });

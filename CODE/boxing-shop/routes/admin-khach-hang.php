<?php

use App\Http\Controllers\AdminKhachHangController;
use App\Http\Middleware\KiemTraAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', KiemTraAdmin::class])
    ->prefix('admin/khach-hang')
    ->name('admin.khach-hang.')
    ->group(function () {
        Route::get('/', [AdminKhachHangController::class, 'index'])->name('index');
        Route::get('/{id}', [AdminKhachHangController::class, 'show'])
            ->whereNumber('id')->name('show');
    });

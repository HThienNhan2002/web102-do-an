<?php

use App\Http\Controllers\AdminDonHangController;
use App\Http\Middleware\KiemTraAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', KiemTraAdmin::class])
    ->prefix('admin/don-hang')
    ->name('admin.don-hang.')
    ->group(function () {
        Route::get('/', [AdminDonHangController::class, 'index'])->name('index');
        Route::get('/{id}', [AdminDonHangController::class, 'show'])
            ->whereNumber('id')->name('show');
        Route::patch('/{id}', [AdminDonHangController::class, 'capNhat'])
            ->whereNumber('id')->name('cap-nhat');
    });

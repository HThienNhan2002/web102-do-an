<?php

use App\Http\Controllers\AdminGiaThanhVienController;
use App\Http\Middleware\KiemTraAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', KiemTraAdmin::class])
    ->prefix('admin/gia-thanh-vien')
    ->name('admin.gia-thanh-vien.')
    ->group(function () {
        Route::get('/', [AdminGiaThanhVienController::class, 'edit'])->name('edit');
        Route::patch('/', [AdminGiaThanhVienController::class, 'capNhat'])->name('cap-nhat');
    });

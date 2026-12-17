<?php

use App\Http\Controllers\AdminThongKeController;
use App\Http\Middleware\KiemTraAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', KiemTraAdmin::class])
    ->get('/admin/thong-ke', [AdminThongKeController::class, 'index'])
    ->name('admin.thong-ke.index');

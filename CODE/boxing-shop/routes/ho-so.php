<?php

use App\Http\Controllers\HoSoController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/ho-so', [HoSoController::class, 'edit'])->name('ho-so.edit');
    Route::patch('/ho-so', [HoSoController::class, 'capNhat'])
        ->middleware('throttle:10,1')
        ->name('ho-so.cap-nhat');
});

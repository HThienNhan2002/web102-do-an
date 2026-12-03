<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/gang-tay-{oz}-oz', function ($oz) {
    foreach (config('san_pham') as $sanPham) {
        if ($sanPham['oz'] === (int) $oz) {
            return view('chi-tiet', ['sanPham' => $sanPham]);
        }
    }

    abort(404);
})->whereIn('oz', ['12', '14', '16']);

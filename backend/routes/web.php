<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'app');
Route::view('/reset-password/{token}', 'app')->name('password.reset');
Route::prefix('api')->group(base_path('routes/api.php'));

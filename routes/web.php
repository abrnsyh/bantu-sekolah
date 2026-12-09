<?php

use App\Http\Controllers\StudentApplicationController;
use App\Http\Controllers\StudentStatusController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/daftar', [StudentApplicationController::class, 'create'])
    ->name('student.create');

Route::post('/daftar', [StudentApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('student.store');

Route::get('/daftar/berhasil/{application}', [StudentApplicationController::class, 'confirmation'])
    ->name('student.confirmation');

Route::get('/cek-status', StudentStatusController::class)
    ->middleware('throttle:10,1')
    ->name('student.status');

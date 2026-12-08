<?php

use App\Http\Controllers\StudentApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/daftar', [StudentApplicationController::class, 'create'])
    ->name('student.create');

Route::post('/daftar', [StudentApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('student.store');

Route::get('/daftar/berhasil/{application}', [StudentApplicationController::class, 'confirmation'])
    ->name('student.confirmation');

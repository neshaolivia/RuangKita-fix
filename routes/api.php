<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\KetersediaanController;
use App\Http\Controllers\RuangController;
use Illuminate\Support\Facades\Route;

// Cek ketersediaan per tanggal & kalender pemakaian ruang
Route::get('/ruangs/{ruang}/ketersediaan', [KetersediaanController::class, 'ruang']);
Route::get('/kalender', [KetersediaanController::class, 'kalender']);

// CRUD Ruang
Route::apiResource('ruangs', RuangController::class);

// Booking
Route::post('/bookings', [BookingController::class, 'store']);

// Pembatalan booking
Route::post('/bookings/{booking}/cancel', [
    BookingController::class,
    'cancel'
]);

<?php

use App\Http\Controllers\Web\BerandaController;
use App\Http\Controllers\Web\KelolaRuangController;
use App\Http\Controllers\Web\PesananController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// ---------- Halaman web ----------
Route::get('/', [BerandaController::class, 'beranda'])->name('beranda');
Route::get('/ruang/{ruang}', [BerandaController::class, 'ruang'])->name('ruang.show');
Route::get('/kalender', [BerandaController::class, 'kalender'])->name('kalender');

Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
Route::post('/ruang/{ruang}/pesan', [PesananController::class, 'store'])->name('pesanan.store');
Route::get('/pesanan/{booking}', [PesananController::class, 'show'])->name('pesanan.show');
Route::post('/pesanan/{booking}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');

Route::resource('kelola/ruang', KelolaRuangController::class)
    ->parameters(['ruang' => 'ruang'])
    ->names('kelola.ruang')
    ->except('show');

// ---------- Health check ----------
Route::get('/health', function () {
    // Hanya untuk demo rollback K10: FORCE_HEALTH_FAIL=true membuat /health sengaja gagal.
    if (filter_var(env('FORCE_HEALTH_FAIL', false), FILTER_VALIDATE_BOOLEAN)) {
        return response()->json([
            'status' => 'unhealthy',
            'database' => 'unknown',
            'note' => 'FORCE_HEALTH_FAIL aktif',
        ], 500);
    }

    try {
        DB::connection()->getPdo();
        $db = 'ok';
        $status = 200;
    } catch (\Exception $e) {
        $db = 'error';
        $status = 500;
    }

    return response()->json([
        'status' => $status === 200 ? 'healthy' : 'unhealthy',
        'database' => $db,
        'timestamp' => now()->toIso8601String(),
    ], $status);
});

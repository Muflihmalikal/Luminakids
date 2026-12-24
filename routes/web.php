<?php

use App\Enums\Peran;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Middleware\CekPeran;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('publik.beranda');
})->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware(['auth', CekPeran::class . ':' . Peran::Admin->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.kategori.index'));

        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::patch('/kategori/{kategori}/toggle-aktif', [KategoriController::class, 'toggleAktif'])->name('kategori.toggle-aktif');
    });
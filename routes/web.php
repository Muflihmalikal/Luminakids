<?php

use App\Enums\Peran;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\KoreksiController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\SoalController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Monitoring\DashboardController as MonitoringDashboardController;
use App\Http\Controllers\Monitoring\HargaPaketController;
use App\Http\Controllers\Peserta\DashboardController;
use App\Http\Controllers\Peserta\InvoiceController;
use App\Http\Controllers\Peserta\PembayaranController;
use App\Http\Controllers\Peserta\PendaftaranController;
use App\Http\Controllers\Peserta\SkorController;
use App\Http\Controllers\Publik\KategoriController as PublikKategoriController;
use App\Http\Controllers\Ujian\AuditLogController;
use App\Http\Controllers\Ujian\PersiapanController;
use App\Http\Controllers\Ujian\UjianController;
use App\Http\Middleware\CekPeran;
use App\Http\Middleware\CekSesiUjian;
use App\Models\Kategori;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('publik.beranda', [
        'kategori' => Kategori::where('is_aktif', true)->orderBy('nama')->get(),
    ]);
})->name('beranda');

Route::get('/kategori', [PublikKategoriController::class, 'index'])->name('kategori.index');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'createLinkRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'storeLinkRequest'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('peserta.dashboard');
    Route::post('/pendaftaran/mulai', [PendaftaranController::class, 'mulai'])->name('pendaftaran.mulai');
    Route::get('/pendaftaran/paket', [PendaftaranController::class, 'create'])->name('pendaftaran.paket');
    Route::post('/pendaftaran/paket', [PendaftaranController::class, 'store'])->name('pendaftaran.paket.store');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', CekPeran::class.':'.Peran::Peserta->value])
    ->get('/peserta/skor/{pendaftaran}', [SkorController::class, 'unduh'])
    ->whereNumber('pendaftaran')
    ->middleware('throttle:10,1,skor')
    ->name('peserta.skor.unduh');

Route::middleware(['auth', CekPeran::class.':'.Peran::Peserta->value])
    ->get('/peserta/invoice/{invoice}', [InvoiceController::class, 'show'])
    ->whereNumber('invoice')
    ->name('peserta.invoice.show');

Route::middleware(['auth', CekPeran::class.':'.Peran::Peserta->value])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function () {
        Route::get('/pembayaran/{invoice}', [PembayaranController::class, 'show'])
            ->whereNumber('invoice')
            ->name('pembayaran.show');

        Route::post('/pembayaran/{invoice}', [PembayaranController::class, 'store'])
            ->whereNumber('invoice')
            ->name('pembayaran.store');
    });

Route::middleware(['auth', CekPeran::class.':'.Peran::Peserta->value])
    ->prefix('ujian')
    ->name('ujian.')
    ->group(function () {
        Route::get('/{pendaftaran}/persiapan', [PersiapanController::class, 'show'])
            ->whereNumber('pendaftaran')
            ->name('persiapan');

        Route::post('/{pendaftaran}/mulai', [PersiapanController::class, 'mulai'])
            ->whereNumber('pendaftaran')
            ->middleware('throttle:10,1')
            ->name('mulai');

        Route::get('/{pendaftaran}/kerjakan/{sesi}', [UjianController::class, 'show'])
            ->whereNumber('pendaftaran')
            ->whereNumber('sesi')
            ->middleware(CekSesiUjian::class)
            ->name('kerjakan');
        Route::get('/{pendaftaran}/kerjakan/{sesi}/waktu', [UjianController::class, 'waktu'])
            ->whereNumber('pendaftaran')
            ->whereNumber('sesi')
            ->middleware([CekSesiUjian::class, 'throttle:60,1'])
            ->name('waktu');

        Route::put('/{pendaftaran}/kerjakan/{sesi}/jawaban/{soal}', [UjianController::class, 'simpan'])
            ->whereNumber('pendaftaran')
            ->whereNumber('sesi')
            ->whereNumber('soal')
            ->middleware([CekSesiUjian::class, 'throttle:120,1,jawaban'])
            ->name('jawaban');

        Route::post('/{pendaftaran}/kerjakan/{sesi}/selesai', [UjianController::class, 'selesai'])
            ->whereNumber('pendaftaran')
            ->whereNumber('sesi')
            ->middleware(CekSesiUjian::class)
            ->name('selesai');
        Route::post('/{pendaftaran}/kerjakan/{sesi}/log', [AuditLogController::class, 'simpan'])
            ->whereNumber(['pendaftaran', 'sesi'])
            ->middleware([CekSesiUjian::class, 'throttle:60,1,audit'])
            ->name('log');
    });

Route::middleware(['auth', CekPeran::class.':'.Peran::Admin->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.kategori.index'));

        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::patch('/kategori/{kategori}/toggle-aktif', [KategoriController::class, 'toggleAktif'])->name('kategori.toggle-aktif');

        Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran/{invoice}', [AdminPembayaranController::class, 'show'])
            ->whereNumber('invoice')
            ->name('pembayaran.show');
        Route::post('/pembayaran/{invoice}/tindak-lanjut', [AdminPembayaranController::class, 'tindakLanjut'])
            ->whereNumber('invoice')
            ->name('pembayaran.tindak-lanjut');

        Route::get('/koreksi', [KoreksiController::class, 'index'])->name('koreksi.index');
        Route::get('/koreksi/{sesi}', [KoreksiController::class, 'show'])
            ->whereNumber('sesi')
            ->name('koreksi.show');
        Route::put('/koreksi/{sesi}/soal/{soal}', [KoreksiController::class, 'simpan'])
            ->whereNumber('sesi')
            ->whereNumber('soal')
            ->name('koreksi.simpan');
    });

Route::middleware(['auth', CekPeran::class.':'.Peran::Admin->value.',pembuat_soal'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('soal', SoalController::class)->except('show')->parameters(['soal' => 'soal']);
    });

Route::middleware(['auth', CekPeran::class.':'.Peran::Stakeholder->value])
    ->prefix('monitoring')
    ->name('monitoring.')
    ->group(function () {
        Route::get('/', [MonitoringDashboardController::class, 'index'])->name('dashboard');
        Route::get('/pantauan', [MonitoringDashboardController::class, 'pantauan'])->name('pantauan');
        Route::get('/rekap', [MonitoringDashboardController::class, 'rekap'])->name('rekap');

        Route::get('/harga-paket', [HargaPaketController::class, 'index'])->name('harga-paket');
        Route::put('/kategori/{kategori}/harga', [HargaPaketController::class, 'updateHarga'])
            ->whereNumber('kategori')
            ->name('kategori.harga');
        Route::post('/paket', [HargaPaketController::class, 'simpanPaket'])->name('paket.store');
        Route::put('/paket/{paket}', [HargaPaketController::class, 'simpanPaket'])
            ->whereNumber('paket')
            ->name('paket.update');
        Route::get('/ekspor', [MonitoringDashboardController::class, 'ekspor'])
            ->middleware('throttle:10,1,ekspor')
            ->name('ekspor');
    });

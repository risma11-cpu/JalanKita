<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Warga;
use Illuminate\Support\Facades\Route;

// Pengunjung: hanya landing page, tanpa data laporan.
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [HomeController::class, 'dashboard'])->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'password'])->name('profile.password');

    // Foto privat: hak akses diperiksa di controller melalui ReportPolicy.
    Route::get('/foto/laporan/{photo}', [PhotoController::class, 'report'])->name('photos.report');
    Route::get('/foto/tindak-lanjut/{followUpPhoto}', [PhotoController::class, 'followUp'])->name('photos.followup');

    Route::middleware('role:user')->prefix('warga')->name('warga.')->group(function () {
        Route::get('/dashboard', [Warga\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/peta', [Warga\DashboardController::class, 'map'])->name('map');
        Route::resource('laporan', Warga\ReportController::class)
            ->parameters(['laporan' => 'report'])
            ->names('reports');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/peta', [Admin\DashboardController::class, 'map'])->name('map');
        Route::get('/statistik', [Admin\StatisticController::class, 'index'])->name('statistics');

        // Foto profil admin disimpan privat dan hanya dibuka oleh pemilik akun.
        Route::get('/foto-profil', [ProfileController::class, 'photo'])->name('profile.photo');
        Route::post('/foto-profil', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
        Route::delete('/foto-profil', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');

        Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/{report}', [Admin\ReportController::class, 'show'])->name('reports.show');
        Route::patch('/laporan/{report}/status', [Admin\ReportController::class, 'updateStatus'])->name('reports.status');

        Route::resource('kategori', Admin\CategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kategori' => 'category'])
            ->names('categories');

        Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
        Route::patch('/pengguna/{user}/status', [Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::patch('/pengguna/{user}/sandi', [Admin\UserController::class, 'resetPassword'])->name('users.reset');
    });
});
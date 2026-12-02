
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\PemetaanController;
use App\Http\Controllers\AnalisisController;
use App\Http\Controllers\PenggunaanDatasetController;
use App\Http\Controllers\KewenanganOpdController;
use App\Http\Controllers\PemetaanKewenanganController;
use App\Http\Controllers\PemetaanOtomatisController;

/*
|--------------------------------------------------------------------------
| Route untuk pengguna yang belum login
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */

    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.process');

    /*
    |--------------------------------------------------------------------------
    | Registrasi Akun Baru
    |--------------------------------------------------------------------------
    */

    // Menampilkan halaman daftar akun
    Route::get('/register', [LoginController::class, 'showRegistrationForm'])
        ->name('register');

    // Memproses pendaftaran akun
    Route::post('/register', [LoginController::class, 'register'])
        ->name('register.store');

});

/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Route yang membutuhkan login
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Dataset
    |--------------------------------------------------------------------------
    */

    Route::get('/dataset', [DatasetController::class, 'index'])
        ->name('dataset.index');

    Route::post('/dataset/import', [DatasetController::class, 'import'])
        ->name('dataset.import');

    // Tombol klasifikasi di halaman dataset
    Route::post('/dataset/classify', [DatasetController::class, 'classify'])
        ->name('dataset.classify');

    // Nama/URL lama agar view lama tetap berjalan
    Route::post('/dataset/klasifikasi', [DatasetController::class, 'classify'])
        ->name('dataset.klasifikasi');

    Route::get(
        '/dataset/belum-terklasifikasi',
        [DatasetController::class, 'belumTerklasifikasi']
    )->name('dataset.belum-terklasifikasi');

    /*
    |--------------------------------------------------------------------------
    | Pemetaan Dataset
    |--------------------------------------------------------------------------
    */

    Route::get('/pemetaan', [PemetaanController::class, 'index'])
        ->name('pemetaan.index');

    /*
    |--------------------------------------------------------------------------
    | Analisis
    |--------------------------------------------------------------------------
    */

    Route::get('/analisis', [AnalisisController::class, 'index'])
        ->name('analisis.index');

    Route::get(
        '/analisis/penggunaan-dataset',
        [PenggunaanDatasetController::class, 'index']
    )->name('analisis.penggunaan-dataset');

    Route::get('/analisis/export', [AnalisisController::class, 'export'])
        ->name('analisis.export');

    /*
    |--------------------------------------------------------------------------
    | Kewenangan OPD (modul lama)
    |--------------------------------------------------------------------------
    */

    Route::get('/kewenangan-opd', [KewenanganOpdController::class, 'index'])
        ->name('kewenangan-opd.index');

    /*
    |--------------------------------------------------------------------------
    | Pemetaan Kewenangan dan Pemanfaatan Dataset
    |--------------------------------------------------------------------------
    */

    Route::prefix('pemetaan-kewenangan')
        ->name('pemetaan-kewenangan.')
        ->group(function () {

            // Daftar dataset
            Route::get(
                '/',
                [PemetaanKewenanganController::class, 'index']
            )->name('index');

            // Detail pemetaan satu dataset
            Route::get(
                '/{id}',
                [PemetaanKewenanganController::class, 'show']
            )->whereNumber('id')->name('show');

            // Simpan pejabat khusus per dataset
            Route::post(
                '/{id}/pejabat',
                [PemetaanKewenanganController::class, 'simpanPejabat']
            )->whereNumber('id')->name('pejabat.simpan');

            // Jalankan pemetaan otomatis
            Route::post(
                '/{id}/jalankan-otomatis',
                [PemetaanOtomatisController::class, 'jalankan']
            )->whereNumber('id')->name('jalankan-otomatis');

        });

});

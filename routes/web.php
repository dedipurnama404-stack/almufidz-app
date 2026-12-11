<?php

use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\KatalogAdminController;
use App\Http\Controllers\Admin\LaporanAdminController;
use App\Http\Controllers\Admin\PelangganAdminController;
use App\Http\Controllers\Admin\PesananAdminController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\PelangganAuthController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\Pelanggan\AkunController;
use App\Http\Controllers\Pelanggan\KatalogController;
use App\Http\Controllers\Pelanggan\PesananController;
use Illuminate\Support\Facades\Route;

// Halaman pertama langsung Login Pelanggan
Route::get('/', [PelangganAuthController::class, 'showLogin'])->name('login');
Route::get('/masuk', [PelangganAuthController::class, 'showLogin']);
Route::post('/masuk', [PelangganAuthController::class, 'login'])->name('login.submit');

Route::get('/daftar', [PelangganAuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [PelangganAuthController::class, 'register'])->name('register.submit');

// Jalur Pelanggan (guard: pelanggan)
Route::middleware(['pelanggan.aktif'])->group(function () {
    Route::post('/keluar', [PelangganAuthController::class, 'logout'])->name('pelanggan.logout');

    // Layar wajib ganti kata sandi
    Route::get('/wajib-ganti-password', [PelangganAuthController::class, 'showGantiPassword'])
        ->name('pelanggan.ganti-password');
    Route::post('/wajib-ganti-password', [PelangganAuthController::class, 'updateGantiPassword'])
        ->name('pelanggan.ganti-password.update');

    // Halaman utama pelanggan (terkunci jika wajib_ganti_password = true)
    Route::middleware(['pelanggan.password'])->group(function () {
        Route::get('/katalog', [KatalogController::class, 'index'])->name('pelanggan.katalog');

        Route::get('/pesanan/buat', [PesananController::class, 'create'])->name('pelanggan.pesanan.create');
        Route::post('/pesanan', [PesananController::class, 'store'])->name('pelanggan.pesanan.store');

        Route::get('/pesanan-saya', [PesananController::class, 'index'])->name('pelanggan.pesanan.index');
        Route::post('/pesanan/{id_pesanan}/bukti-bayar', [PesananController::class, 'uploadBukti'])
            ->name('pelanggan.pesanan.upload-bukti');
        Route::post('/pesanan/{id_pesanan}/batalkan', [PesananController::class, 'batalkan'])
            ->name('pelanggan.pesanan.batalkan');

        Route::get('/akun', [AkunController::class, 'edit'])->name('pelanggan.akun.edit');
        Route::put('/akun', [AkunController::class, 'update'])->name('pelanggan.akun.update');
    });
});

// Jalur Berkas Privat (hanya admin atau pelanggan pemilik pesanan)
Route::get('/berkas/desain/{id_pesanan}', [FileController::class, 'desain'])->name('berkas.desain');
Route::get('/berkas/bukti/{id_pembayaran}', [FileController::class, 'bukti'])->name('berkas.bukti');

// Jalur Admin (guard: admin)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware(['admin.auth'])->group(function () {
        Route::post('/keluar', [AdminAuthController::class, 'logout'])->name('logout');

        // Dashboard Utama Admin
        Route::get('/dashboard', [DashboardAdminController::class, 'index'])->name('dashboard');

        // Laporan Lengkap Admin
        Route::get('/laporan', [LaporanAdminController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/ekspor-csv', [LaporanAdminController::class, 'exportCsv'])->name('laporan.csv');

        // Pesanan Admin
        Route::get('/pesanan', [PesananAdminController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/buat', [PesananAdminController::class, 'create'])->name('pesanan.create');
        Route::post('/pesanan', [PesananAdminController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan/{id_pesanan}', [PesananAdminController::class, 'show'])->name('pesanan.show');
        Route::post('/pesanan/{id_pesanan}/terima-pembayaran', [PesananAdminController::class, 'terimaPembayaran'])
            ->name('pesanan.terima-pembayaran');
        Route::post('/pesanan/{id_pesanan}/konfirmasi-tunai', [PesananAdminController::class, 'konfirmasiTunai'])
            ->name('pesanan.konfirmasi-tunai');
        Route::post('/pesanan/{id_pesanan}/tolak-pembayaran', [PesananAdminController::class, 'tolakPembayaran'])
            ->name('pesanan.tolak-pembayaran');
        Route::post('/pesanan/{id_pesanan}/ubah-status', [PesananAdminController::class, 'ubahStatus'])
            ->name('pesanan.ubah-status');
        Route::post('/pesanan/{id_pesanan}/selesaikan', [PesananAdminController::class, 'selesaikan'])
            ->name('pesanan.selesaikan');
        Route::post('/pesanan/{id_pesanan}/batalkan', [PesananAdminController::class, 'batalkan'])
            ->name('pesanan.batalkan');

        // Katalog & Stok Admin
        Route::get('/katalog', [KatalogAdminController::class, 'index'])->name('katalog.index');
        Route::get('/katalog/tambah', [KatalogAdminController::class, 'create'])->name('katalog.create');
        Route::post('/katalog', [KatalogAdminController::class, 'store'])->name('katalog.store');
        Route::post('/katalog/aksi-massal', [KatalogAdminController::class, 'bulkAction'])->name('katalog.bulk');
        Route::get('/katalog/{sku}/ubah', [KatalogAdminController::class, 'edit'])->name('katalog.edit');
        Route::put('/katalog/{sku}', [KatalogAdminController::class, 'update'])->name('katalog.update');
        Route::delete('/katalog/{sku}', [KatalogAdminController::class, 'destroy'])->name('katalog.destroy');
        Route::post('/katalog/{sku}/stok', [KatalogAdminController::class, 'updateStok'])->name('katalog.update-stok');

        // Pelanggan Admin
        Route::get('/pelanggan', [PelangganAdminController::class, 'index'])->name('pelanggan.index');
        Route::post('/pelanggan', [PelangganAdminController::class, 'store'])->name('pelanggan.store');
        Route::post('/pelanggan/{id_pelanggan}/reset-password', [PelangganAdminController::class, 'resetPassword'])
            ->name('pelanggan.reset-password');
        Route::post('/pelanggan/{id_pelanggan}/toggle-status', [PelangganAdminController::class, 'toggleStatus'])
            ->name('pelanggan.toggle-status');
    });
});

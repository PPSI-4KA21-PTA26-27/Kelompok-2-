<?php

use App\Http\Controllers\AuthAdminController;
use App\Http\Controllers\AuthPelangganController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\PublicProfilController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KeranjangCheckoutController;
use App\Http\Controllers\PesananPelangganController;
use App\Http\Controllers\AdminPesananController;

// Rute Publik (UC-01 & UC-02)
Route::get('/', [PublicProfilController::class, 'index'])->name('beranda');
Route::get('/portofolio', [PublicProfilController::class, 'portofolio'])->name('portofolio');
Route::get('/testimoni', [PublicProfilController::class, 'testimoni'])->name('testimoni');
Route::get('/kontak', [PublicProfilController::class, 'kontak'])->name('kontak');
Route::get('/katalog', [KatalogController::class, 'katalog'])->name('katalog');
Route::get('/produk/{id}', [KatalogController::class, 'detail'])->name('produk.detail');

// Rute Autentikasi Pelanggan (UC-13 & UC-14)
Route::get('/login', [AuthPelangganController::class, 'showAuth'])->name('login');
Route::get('/register', [AuthPelangganController::class, 'showAuth'])->name('register');
Route::post('/register', [AuthPelangganController::class, 'register'])->name('pelanggan.register');
Route::post('/login', [AuthPelangganController::class, 'login'])->name('pelanggan.login');
Route::post('/logout', [AuthPelangganController::class, 'logout'])->name('pelanggan.logout');

// Rute Keranjang, Checkout, dan Invoice (UC-03) - Sprint 2, hanya untuk pelanggan yang sudah login
Route::middleware('auth:pelanggan')->group(function () {
    Route::post('/keranjang/tambah/{id}', [KeranjangCheckoutController::class, 'addToCart'])->name('keranjang.tambah');
    Route::get('/keranjang', [KeranjangCheckoutController::class, 'keranjang'])->name('keranjang.index');
    Route::patch('/keranjang/{id}', [KeranjangCheckoutController::class, 'ubahJumlah'])->name('keranjang.ubah');
    Route::delete('/keranjang/{id}', [KeranjangCheckoutController::class, 'hapusItem'])->name('keranjang.hapus');
    Route::get('/checkout', [KeranjangCheckoutController::class, 'checkout'])->name('checkout.form');
    Route::post('/checkout', [KeranjangCheckoutController::class, 'simpanPesanan'])->name('checkout.simpan');
    Route::get('/pesanan/{kode}', [PesananPelangganController::class, 'invoice'])->name('pesanan.invoice');
    Route::post('/pesanan/{kode}/bukti', [PesananPelangganController::class, 'simpanBukti'])->name('pesanan.bukti');
    Route::get('/pesanan', [PesananPelangganController::class, 'pesananSaya'])->name('pesanan.saya');

});

// Rute Autentikasi & Dashboard Admin (UC-06)
Route::prefix('admin')->group(function () {
    Route::get('/login', [AuthAdminController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AuthAdminController::class, 'loginAdmin'])->name('admin.login.post');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/dashboard', [AuthAdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::post('/logout', [AuthAdminController::class, 'logoutAdmin'])->name('admin.logout');
         Route::get('/pesanan', [AdminPesananController::class, 'index'])->name('admin.pesanan.index');
        Route::get('/pesanan/{id}/bukti', [AdminPesananController::class, 'bukti'])->name('admin.pesanan.bukti');
        Route::post('/pesanan/{id}/terima', [AdminPesananController::class, 'terima'])->name('admin.pesanan.terima');
        Route::post('/pesanan/{id}/tolak', [AdminPesananController::class, 'tolak'])->name('admin.pesanan.tolak');
    });
});

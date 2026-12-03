<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GudangController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PesanUlangController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\SopirController;
use App\Http\Controllers\StafController;
use App\Http\Controllers\StokController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KeranjangController;

// Halaman awal: pilih masuk sebagai siapa
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->dashboardRoute())
        : view('home');
})->name('home');

// ---------- Login / register ----------
Route::middleware('guest')->group(function () {
    Route::get('/login/{role}', [AuthController::class, 'showLogin'])
        ->whereIn('role', User::ROLES)->name('login');
    Route::post('/login/{role}', [AuthController::class, 'login'])
        ->whereIn('role', User::ROLES)->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- Pelanggan (aplikasi pelanggan) ----------
Route::middleware(['auth', 'role:pelanggan'])->prefix('pelanggan')->name('pelanggan.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'pelanggan'])->name('dashboard');
    Route::get('/katalog', [KatalogController::class, 'pelanggan'])->name('katalog');          // F-01
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/buat', [PesananController::class, 'create'])->name('pesanan.create'); // F-01, F-02
    Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
    Route::get('/pesanan/{order}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::get('/pesanan/{order}/nota', [PesananController::class, 'nota'])->name('pesanan.nota'); // F-05
    Route::post('/pesanan/{order}/terima', [PesananController::class, 'terimaPelanggan'])->name('pesanan.terima'); // F-08
    Route::get('/bon', [BonController::class, 'pelanggan'])->name('bon');
    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang');
    Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
    Route::patch('/keranjang/{item}', [KeranjangController::class, 'update'])->name('keranjang.update');
    Route::delete('/keranjang/{item}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');                    // F-06
});

// ---------- Kasir dan Pemilik (web kasir) ----------
Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'kasir'])->name('kasir.dashboard');
});

Route::middleware(['auth', 'role:kasir,owner'])->prefix('staf')->name('staf.')->group(function () {
    // F-02 dan F-05: pesanan, konfirmasi, nota, pembayaran
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/buat', [PesananController::class, 'create'])->name('pesanan.create');
    Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
    Route::get('/pesanan/{order}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::get('/pesanan/{order}/nota', [PesananController::class, 'nota'])->name('pesanan.nota');
    Route::post('/pesanan/{order}/konfirmasi', [PesananController::class, 'konfirmasi'])->name('pesanan.konfirmasi');
    Route::post('/pesanan/{order}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
    Route::post('/pesanan/{order}/bayar', [PesananController::class, 'bayar'])->name('pesanan.bayar');
    Route::post('/pesanan/{order}/selisih', [PesananController::class, 'selisih'])->name('pesanan.selisih'); // F-08

    // F-03: harga dan ketersediaan
    Route::get('/harga', [KatalogController::class, 'harga'])->name('harga');

    // F-06: bon
    Route::get('/bon', [BonController::class, 'index'])->name('bon.index');
    Route::get('/bon/{customer}', [BonController::class, 'show'])->name('bon.show');
    Route::post('/bon/{customer}', [BonController::class, 'bayar'])->name('bon.bayar');

    // Data pelanggan (termasuk pelanggan telepon tanpa akun)
    Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
    Route::get('/pelanggan/buat', [PelangganController::class, 'create'])->name('pelanggan.create');
    Route::post('/pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
    Route::get('/pelanggan/{customer}', [PelangganController::class, 'show'])->name('pelanggan.show');
    Route::get('/pelanggan/{customer}/edit', [PelangganController::class, 'edit'])->name('pelanggan.edit');
    Route::put('/pelanggan/{customer}', [PelangganController::class, 'update'])->name('pelanggan.update');
});

// ---------- Pemilik ----------
Route::middleware(['auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'owner'])->name('dashboard');

    Route::resource('produk', ProdukController::class)
        ->except('show')
        ->parameters(['produk' => 'product']);

    Route::patch('/pelanggan/{customer}/langganan', [PelangganController::class, 'toggleLangganan'])->name('pelanggan.langganan');

    // F-04: stok dan pesan ulang
    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::post('/stok/{product}/penyesuaian', [StokController::class, 'penyesuaian'])->name('stok.penyesuaian');
    Route::post('/stok/hitungan/{count}/terapkan', [StokController::class, 'terapkan'])->name('stok.terapkan');
    Route::post('/stok/hitungan/{count}/abaikan', [StokController::class, 'abaikan'])->name('stok.abaikan');

    Route::get('/pesan-ulang', [PesanUlangController::class, 'index'])->name('pesanulang.index');
    Route::post('/pesan-ulang', [PesanUlangController::class, 'store'])->name('pesanulang.store');
    Route::get('/pesan-ulang/{po}', [PesanUlangController::class, 'show'])->name('pesanulang.show');
    Route::post('/pesan-ulang/{po}/terima', [PesanUlangController::class, 'terima'])->name('pesanulang.terima');
    Route::post('/pemasok', [PesanUlangController::class, 'simpanPemasok'])->name('pemasok.store');

    // F-10: laporan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');

    // F-09: akun staf
    Route::get('/staf', [StafController::class, 'index'])->name('staf.index');
    Route::post('/staf', [StafController::class, 'store'])->name('staf.store');
    Route::patch('/staf/{user}/password', [StafController::class, 'password'])->name('staf.password');
    Route::delete('/staf/{user}', [StafController::class, 'destroy'])->name('staf.destroy');
});

// ---------- Petugas gudang (tablet) ----------
Route::middleware(['auth', 'role:gudang'])->prefix('gudang')->name('gudang.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'gudang'])->name('dashboard');
    Route::get('/pesanan/{order}', [GudangController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{order}/siap', [GudangController::class, 'siap'])->name('pesanan.siap');
    Route::post('/pesanan/{order}/muat', [GudangController::class, 'muat'])->name('pesanan.muat');
    Route::post('/item/{item}/cek', [GudangController::class, 'cek'])->name('item.cek');
    Route::get('/stok', [GudangController::class, 'stok'])->name('stok');
    Route::post('/stok', [GudangController::class, 'simpanStok'])->name('stok.simpan');
});

// ---------- Sopir (ponsel) ----------
Route::middleware(['auth', 'role:sopir'])->prefix('sopir')->name('sopir.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'sopir'])->name('dashboard');
    Route::get('/antaran/{order}', [SopirController::class, 'show'])->name('antaran.show');
    Route::post('/antaran/{order}/mulai', [SopirController::class, 'mulai'])->name('antaran.mulai');
    Route::post('/antaran/{order}/terima', [SopirController::class, 'terima'])->name('antaran.terima');
});

// ---------- Halaman demo bawaan template Dasher ----------
Route::view('/demo', 'dashboard-demo')->name('dashboard');
Route::view('/blank', 'pages.blank')->name('blank');
Route::view('/sign-in', 'auth.sign-in')->name('sign-in');
Route::view('/sign-up', 'auth.sign-up')->name('sign-up');
Route::view('/forget-password', 'auth.forget-password')->name('forget-password');
Route::view('/reset-password', 'auth.reset-password')->name('reset-password');
Route::view('/otp-verification', 'auth.otp-verification')->name('otp-verification');
Route::view('/404-error', 'errors.404-error')->name('404-error');
Route::view('/maintenance', 'errors.maintenance')->name('maintenance');

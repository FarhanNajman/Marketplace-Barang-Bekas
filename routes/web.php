<?php

use App\Http\Controllers\Admin\AdminBarangController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminKategoriController;
use App\Http\Controllers\Admin\AdminLaporanController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminWilayahController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\LupaPasswordController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\LaporanBarangController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

// Halaman Utama langsung menampilkan Katalog Barang (tanpa beranda promosi terpisah)
Route::get('/', [BarangController::class, 'index'])->name('beranda');
Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
Route::get('/wilayah/sub-wilayah', [BarangController::class, 'subWilayah'])->name('wilayah.sub');
Route::view('/tentang', 'tentang')->name('tentang');

// Manajemen Listing Barang (Hanya untuk pengguna yang sudah login)
Route::middleware('auth')->group(function () {
    Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
    Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
    Route::get('/barang/{barang}/edit', [BarangController::class, 'edit'])->name('barang.edit');
    Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
    Route::patch('/barang/{barang}/status', [BarangController::class, 'updateStatus'])->name('barang.update-status');
    Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');
    Route::post('/barang/{barang}/laporkan', [LaporanBarangController::class, 'store'])->name('barang.laporkan');
});

// Halaman Detail Barang (Publik — diletakkan setelah /barang/tambah agar tidak tertangkap wildcard)
Route::get('/barang/{barang}', [BarangController::class, 'show'])->name('barang.show');

// Fitur Room Chat & Notifikasi Pesan (Hanya untuk pengguna yang sudah login)
Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/barang/{barang}/chat', [ChatController::class, 'mulai'])->name('chat.mulai');
    Route::get('/barang/{barang}/chat', [ChatController::class, 'mulai'])->name('chat.mulai.get');
    Route::get('/chat/{roomChat}', [ChatController::class, 'show'])
        ->whereNumber('roomChat')
        ->name('chat.show');
    Route::post('/chat/{roomChat}/pesan', [ChatController::class, 'kirimPesan'])
        ->whereNumber('roomChat')
        ->name('chat.pesan.store');
    Route::delete('/chat/{roomChat}/pesan/{pesan}', [ChatController::class, 'hapusPesan'])
        ->whereNumber(['roomChat', 'pesan'])
        ->name('chat.pesan.destroy');
    Route::post('/chat/{roomChat}/pesan/{pesan}/laporkan', [ChatController::class, 'laporkanPesan'])
        ->whereNumber(['roomChat', 'pesan'])
        ->name('chat.pesan.laporkan');
    Route::post('/chat/{roomChat}/baca', [ChatController::class, 'tandaiDibaca'])
        ->whereNumber('roomChat')
        ->name('chat.baca');
    Route::get('/chat/{roomChat}/pesan-baru', [ChatController::class, 'pesanBaru'])
        ->whereNumber('roomChat')
        ->name('chat.pesan.baru');
    Route::get('/chat-notifikasi/status', [ChatController::class, 'notifikasiStatus'])
        ->name('chat.notifikasi.status');
    Route::post('/web-push/subscribe', [PushSubscriptionController::class, 'store'])
        ->name('webpush.subscribe');
    Route::post('/web-push/unsubscribe', [PushSubscriptionController::class, 'destroy'])
        ->name('webpush.unsubscribe');
});

// Fitur Wishlist (Hanya untuk pengguna yang sudah login)
Route::middleware('auth')->group(function () {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/wishlist/{barang}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
});

// Fitur Profil & Listing Penjual (Dipisah Barang Tersedia dan Terjual)
Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfilController::class, 'profilSaya'])->name('profil.saya');
    Route::get('/profil/edit', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
});

Route::get('/penjual/{username}', [ProfilController::class, 'show'])->name('profil.show');

// Endpoint ringan pemeriksaan status sesi untuk mencegah pemulihan halaman privat dari bfcache setelah logout
Route::get('/auth/session-status', [AuthController::class, 'sessionStatus'])->name('auth.session-status');

// Fitur Autentikasi (Registrasi, Verifikasi OTP Nomor HP, Login, & Logout)
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/register/verifikasi-otp', [AuthController::class, 'showVerifyPhoneForm'])->name('register.verify.form');
    Route::post('/register/verifikasi-otp', [AuthController::class, 'verifyPhoneOtp'])->name('register.verify.submit');
    Route::post('/register/kirim-ulang-otp', [AuthController::class, 'resendPhoneOtp'])->name('register.verify.resend');

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Fitur Lupa Password (melalui Nomor HP Terverifikasi [OTP] atau Email Terverifikasi [Link])
Route::prefix('lupa-password')->group(function () {
    Route::get('/', [LupaPasswordController::class, 'showRequestForm'])
        ->name('password.request');

    Route::post('/no-hp', [LupaPasswordController::class, 'sendPhoneOtp'])
        ->name('password.phone.send');

    Route::get('/verifikasi-otp', [LupaPasswordController::class, 'showVerifyOtpForm'])
        ->name('password.phone.verify.form');

    Route::post('/verifikasi-otp', [LupaPasswordController::class, 'resetWithPhoneOtp'])
        ->name('password.phone.reset');

    Route::post('/email', [LupaPasswordController::class, 'sendEmailResetLink'])
        ->name('password.email');
});

Route::get('/reset-password/{token}', [LupaPasswordController::class, 'showResetEmailForm'])
    ->name('password.reset');

Route::post('/reset-password', [LupaPasswordController::class, 'resetWithEmailToken'])
    ->name('password.update');

// Panel Admin BARANTAU (Hanya untuk pengguna terautentikasi dengan role admin)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/kategori', [AdminKategoriController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [AdminKategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{kategori}', [AdminKategoriController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{kategori}', [AdminKategoriController::class, 'destroy'])->name('kategori.destroy');

        Route::get('/wilayah', [AdminWilayahController::class, 'index'])->name('wilayah.index');
        Route::post('/wilayah', [AdminWilayahController::class, 'store'])->name('wilayah.store');
        Route::put('/wilayah/{wilayah}', [AdminWilayahController::class, 'update'])->name('wilayah.update');
        Route::delete('/wilayah/{wilayah}', [AdminWilayahController::class, 'destroy'])->name('wilayah.destroy');

        Route::get('/barang', [AdminBarangController::class, 'index'])->name('barang.index');
        Route::delete('/barang/{barang}', [AdminBarangController::class, 'destroy'])->name('barang.destroy');

        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
        Route::patch('/laporan/{laporan}/abaikan', [AdminLaporanController::class, 'abaikan'])->name('laporan.abaikan');
        Route::patch('/laporan/{laporan}/tindaklanjuti', [AdminLaporanController::class, 'tindaklanjuti'])->name('laporan.tindaklanjuti');
        Route::patch('/laporan-pesan/{laporanPesan}/abaikan', [AdminLaporanController::class, 'abaikanPesan'])->name('laporan-pesan.abaikan');
        Route::patch('/laporan-pesan/{laporanPesan}/tindaklanjuti', [AdminLaporanController::class, 'tindaklanjutiPesan'])->name('laporan-pesan.tindaklanjuti');

        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('pengguna.index');
        Route::patch('/pengguna/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('pengguna.toggle-status');
    });

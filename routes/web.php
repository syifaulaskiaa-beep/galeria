<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Artist\ArtworkController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Curator\CurationController;
use App\Http\Controllers\Curator\SessionController as CuratorSession;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LotController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [HomeController::class, 'catalog'])->name('catalog');
Route::get('/lot/{lot}', [LotController::class, 'show'])->name('lots.show');
Route::get('/lot/{lot}/state', [LotController::class, 'state'])->name('lots.state');
Route::get('/sesi/{session}', [SessionController::class, 'show'])->name('sessions.show');
Route::get('/verifikasi/{code}', [OrderController::class, 'verify'])->name('certificate.verify');
Route::get('/foto/{path}', FotoController::class)->where('path', '.*')->name('foto');

Route::post('/asisten', \App\Http\Controllers\AssistantController::class)->middleware('throttle:8,1')->name('assistant');

Route::post('/ai/isi-otomatis', [\App\Http\Controllers\AiToolsController::class, 'autofill'])->middleware(['auth', 'role:artist', 'throttle:8,1'])->name('ai.autofill');
Route::post('/ai/nilai/{artwork}', [\App\Http\Controllers\AiToolsController::class, 'review'])->middleware(['auth', 'role:curator', 'throttle:8,1'])->name('ai.review');

Route::post('/ai/sesi', [\App\Http\Controllers\AiToolsController::class, 'session'])->middleware(['auth', 'role:curator', 'throttle:8,1'])->name('ai.session');
Route::post('/ai/admin', [\App\Http\Controllers\AiToolsController::class, 'admin'])->middleware(['auth', 'role:admin', 'throttle:8,1'])->name('ai.admin');

// Webhook payment gateway (tanpa CSRF; diamankan tanda tangan HMAC)
Route::post('/webhook/payment', [GatewayController::class, 'webhook'])->name('webhook.payment');

// Tamu
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/masuk-demo', [AuthController::class, 'demoLogin'])->middleware('throttle:30,1')->name('login.demo');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

// Pengguna masuk
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    Route::post('/sesi/{session}/daftar', [SessionController::class, 'register'])->name('sessions.register');
    Route::post('/lot/{lot}/tawar', [LotController::class, 'bid'])->middleware('throttle:60,1')->name('lots.bid');
    Route::post('/lot/{lot}/auto', [LotController::class, 'autoBid'])->middleware('throttle:30,1')->name('lots.autobid');

    Route::get('/bayar/{reference}', [GatewayController::class, 'checkout'])->name('gateway.checkout');
    Route::post('/bayar/{reference}', [GatewayController::class, 'pay'])->name('gateway.pay');
    Route::get('/struk/{reference}', [GatewayController::class, 'receipt'])->name('gateway.receipt');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/bayar', [OrderController::class, 'pay'])->name('orders.pay');
    Route::get('/pesanan/{order}/sertifikat', [OrderController::class, 'certificate'])->name('orders.certificate');
});

// Seniman
Route::prefix('seniman')->name('artist.')->middleware(['auth', 'role:artist'])->group(function () {
    Route::get('/karya', [ArtworkController::class, 'index'])->name('artworks.index');
    Route::get('/karya/baru', [ArtworkController::class, 'create'])->name('artworks.create');
    Route::post('/karya', [ArtworkController::class, 'store'])->name('artworks.store');
    Route::post('/karya/deskripsi-ai', \App\Http\Controllers\Artist\AiController::class)->middleware('throttle:10,1')->name('artworks.ai');
    Route::get('/pendapatan', [ArtworkController::class, 'earnings'])->name('earnings');
});

// Kurator
Route::prefix('kurator')->name('curator.')->middleware(['auth', 'role:curator'])->group(function () {
    Route::get('/', [CurationController::class, 'queue'])->name('queue');
    Route::post('/karya/{artwork}', [CurationController::class, 'decide'])->name('decide');
    Route::get('/sesi', [CuratorSession::class, 'index'])->name('sessions');
    Route::post('/sesi', [CuratorSession::class, 'store'])->name('sessions.store');
    Route::post('/sesi/{session}/lot', [CuratorSession::class, 'addLot'])->name('sessions.lots');
    Route::post('/sesi/{session}/terbitkan', [CuratorSession::class, 'publish'])->name('sessions.publish');
});

// Admin
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengguna', [AdminController::class, 'users'])->name('users');
    Route::post('/pengguna/{user}/peran', [AdminController::class, 'updateRole'])->name('users.role');
    Route::get('/audit', [AdminController::class, 'audit'])->name('audit');
    Route::get('/pesanan', [AdminController::class, 'orders'])->name('orders');
    Route::get('/pembayaran', [PaymentController::class, 'index'])->name('payments');
    Route::get('/pembayaran/{payment}/bukti', [PaymentController::class, 'proof'])->name('payments.proof');
    Route::post('/pembayaran/{payment}/terima', [PaymentController::class, 'approve'])->name('payments.approve');
    Route::post('/pembayaran/{payment}/tolak', [PaymentController::class, 'reject'])->name('payments.reject');
});
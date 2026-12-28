<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerReservationController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PantryController;
use App\Http\Controllers\PartnerRegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SellerItemController;
use Illuminate\Support\Facades\Route;

// === AREA PUBLIK (Semua Pengunjung) ===
Route::get('/', [DashboardController::class, 'home'])->name('home');
Route::get('/dampak', [DashboardController::class, 'impact'])->name('impact');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/ulasan', [ReviewController::class, 'index'])->name('reviews.index');
Route::post('/ulasan', [ReviewController::class, 'store'])->middleware('auth')->name('reviews.store');

// === AUTENTIKASI & DEMO SANDBOX ===
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/demo-login/{role}', [AuthController::class, 'demoLogin'])->name('demo.login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// === DASHBOARD TERPADU & ONBOARDING MITRA ===
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Onboarding & Verifikasi Mitra UMKM (Alur 2 Tahap)
    Route::get('/mitra/onboarding', [PartnerRegistrationController::class, 'onboarding'])
        ->name('partner.onboarding');
    Route::post('/mitra/onboarding', [PartnerRegistrationController::class, 'storeOnboarding'])
        ->middleware('throttle:10,1')
        ->name('partner.onboarding.post');
    Route::get('/mitra/menunggu-verifikasi', [PartnerRegistrationController::class, 'pending'])
        ->name('partner.pending');
});

// === ROUTE KHUSUS PEMBELI ===
Route::middleware(['auth', 'role:buyer'])->group(function () {
    Route::post('/katalog/klaim-kombo', [CatalogController::class, 'claimCombo'])
        ->middleware('throttle:10,1')
        ->name('catalog.claim.combo');
    Route::post('/katalog/{item}/klaim', [CatalogController::class, 'claim'])
        ->middleware('throttle:10,1')
        ->name('catalog.claim');
    Route::post('/reservations/{reservation}/cancel', [CatalogController::class, 'cancel'])
        ->middleware('throttle:10,1')
        ->name('reservations.cancel');
    Route::get('/klaim', [BuyerReservationController::class, 'index'])->name('buyer.reservations');

    // Smart Pantry (AI Pendukung - FR-09)
    Route::get('/pantry', [PantryController::class, 'index'])->name('buyer.pantry');
    Route::post('/pantry', [PantryController::class, 'store'])->name('buyer.pantry.store');
    Route::patch('/pantry/{item}/status', [PantryController::class, 'updateStatus'])->name('buyer.pantry.status');
    Route::post('/pantry/{item}/suggest', [PantryController::class, 'suggestRecipe'])->name('buyer.pantry.suggest');
    Route::delete('/pantry/{item}', [PantryController::class, 'destroy'])->name('buyer.pantry.destroy');
});

// === ROUTE KHUSUS PENJUAL UMKM (Wajib Terverifikasi Admin) ===
Route::middleware(['auth', 'role:seller', 'seller.verified'])->group(function () {
    Route::get('/stok', [SellerItemController::class, 'index'])->name('seller.items.index');
    Route::post('/stok', [SellerItemController::class, 'store'])->name('seller.items.store');
    Route::get('/penjualan', [SellerItemController::class, 'sales'])->name('seller.sales');
    Route::post('/validasi-kode', [SellerItemController::class, 'verifyCode'])->name('seller.verify');
    Route::put('/stok/{item}', [SellerItemController::class, 'update'])->name('seller.items.update');
    Route::delete('/stok/{item}', [SellerItemController::class, 'destroy'])->name('seller.items.destroy');

    // Asisten AI Penjual (Fitur #2 & #3)
    Route::post('/ai/copy-menu', [AiAssistantController::class, 'generateCopy'])
        ->middleware('throttle:15,1')
        ->name('seller.ai.copy');
    Route::post('/ai/evaluasi-penjualan', [AiAssistantController::class, 'evaluateSales'])
        ->middleware('throttle:15,1')
        ->name('seller.ai.sales');
});

// === LAPORAN ANOMALI (Pembeli & Seller Terverifikasi) ===
Route::middleware(['auth', 'role:buyer,seller'])->group(function () {
    Route::get('/laporan', [ReportController::class, 'index'])
        ->middleware('seller.verified')
        ->name('reports.index');
    Route::post('/laporan', [ReportController::class, 'store'])
        ->middleware(['seller.verified', 'throttle:10,1'])
        ->name('reports.store');
});

// === ROUTE KHUSUS ADMIN ===
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/verifikasi', [AdminController::class, 'verifications'])->name('admin.verifications');
    Route::patch('/admin/verifikasi/{store}/approve', [AdminController::class, 'approveStore'])->name('admin.verifications.approve');
    Route::put('/admin/verifikasi/{store}', [AdminController::class, 'updateStore'])->name('admin.verifications.update');
    Route::patch('/admin/verifikasi/{store}/toggle', [AdminController::class, 'toggleStore'])->name('admin.verifications.toggle');
    Route::delete('/admin/verifikasi/{store}/reject', [AdminController::class, 'rejectStore'])->name('admin.verifications.reject');
    Route::delete('/admin/verifikasi/{store}/hapus', [AdminController::class, 'destroyStore'])->name('admin.verifications.destroy');

    Route::get('/kelola-toko', [AdminController::class, 'stores'])->name('admin.stores');
    Route::patch('/kelola-toko/{store}/toggle', [AdminController::class, 'toggleStore'])->name('admin.stores.toggle');
    Route::get('/kelola-user', [AdminController::class, 'users'])->name('admin.users');
    Route::patch('/kelola-user/{user}/ban', [AdminController::class, 'toggleBan'])->name('admin.users.ban');
    Route::get('/admin/laporan', [ReportController::class, 'adminIndex'])->name('admin.reports.index');
    Route::patch('/admin/laporan/{report}/status', [ReportController::class, 'updateStatus'])->name('admin.reports.status');
    Route::get('/transaksi', [AdminController::class, 'transactions'])->name('admin.transactions');

    // Asisten AI Admin (Fitur #4 & #5)
    Route::post('/ai/sentimen-toko', [AiAssistantController::class, 'analyzeStoreReviews'])
        ->middleware('throttle:15,1')
        ->name('admin.ai.sentiment');
    Route::post('/ai/ringkasan-eksekutif', [AiAssistantController::class, 'summarizeExecutive'])
        ->middleware('throttle:15,1')
        ->name('admin.ai.executive');
});
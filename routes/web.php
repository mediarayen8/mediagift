<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

// Import Controllers (Publik & Customer)
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Customer\GiftBuilderController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\GiftViewerController;
use App\Http\Controllers\Customer\GiftPreviewController;

// Import Controllers (Admin)
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GeneratedWebsiteController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\TemplatePackageController;
use App\Http\Controllers\Admin\PaymentSettingController;
use App\Http\Controllers\Admin\AdminNotificationController;

// Import Models
use App\Models\User;
use App\Models\GeneratedWebsite;
use App\Models\WebsitePersonalization;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Katalog & Beranda Publik (Tanpa Login)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/gift/detail/{slug}', [HomeController::class, 'show'])->name('gift.detail');
Route::get('/gift/demo/{slug}', [HomeController::class, 'demo'])->name('gift.demo');


// ==========================================
// ROUTE AUTENTIKASI (Login & Register)
// ==========================================
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->intended('/')->with('success', 'Berhasil masuk!');
    }

    return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
});

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', function (Request $request) {
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users',
        'password' => 'required|string|min:6|confirmed',
    ]);

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),
        'role' => 'customer',
    ]);

    Auth::login($user);

    return redirect()->route('home')->with('success', 'Akun berhasil dibuat!');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');


// ==========================================
// ROUTE YANG WAJIB LOGIN (Customer / Auth)
// ==========================================
Route::middleware(['auth'])->group(function () {

    // Form Pembuatan Kado (Gift Builder)
    Route::get('/gift/create/{slug}', [GiftBuilderController::class, 'create'])->name('gift.create');
    Route::post('/gift/store/{slug}', [GiftBuilderController::class, 'store'])->name('gift.store');

    // Pratinjau kado draft (sebelum bayar)
    Route::get('/gift/preview/{slug}', [GiftPreviewController::class, 'show'])->name('gift.preview');

    // Checkout & Pembayaran
    Route::get('/gift/checkout/{slug}', [CheckoutController::class, 'show'])->name('gift.checkout');
    Route::post('/gift/checkout/{slug}', [CheckoutController::class, 'process'])->name('gift.checkout.process');

    // Halaman Sukses Setelah Pembayaran
    Route::get('/gift/success/{slug}', [CheckoutController::class, 'success'])->name('gift.success');

    // Halaman Instruksi Pembayaran & Upload Bukti SS
    Route::get('/gift/payment/{slug}/{orderNumber}', [CheckoutController::class, 'instruction'])->name('gift.payment.instruction');
    Route::post('/gift/payment/verify/{orderNumber}', [CheckoutController::class, 'verifyPayment'])->name('gift.payment.verify');
    Route::post('/gift/payment/confirm/{orderNumber}', [CheckoutController::class, 'confirmPayment'])->name('gift.payment.confirm');

});


// ==========================================
// HALAMAN PUBLIK KADO DIGITAL (Penerima)
// ==========================================
// Menggunakan GiftViewerController untuk menangani pengecekan status aktif & render template
Route::get('/gift/{slug}', [GiftViewerController::class, 'show'])->name('gift.show');


// ==========================================
// ROUTE AUTENTIKASI ADMIN (Login & Logout)
// ==========================================
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');


// ==========================================
// ROUTE KHUSUS PANEL ADMIN (Auth + Role Admin)
// ==========================================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    // ---------- Operasional ----------

    // Dashboard
    // CATATAN: sebelumnya ada DUA route '/dashboard' bernama sama (DashboardController dan AdminController).
    // Laravel memakai yang PERTAMA untuk URL-nya, jadi yang tampil selama ini adalah DashboardController.
    // Saya pertahankan itu. Kalau ternyata AdminController@index yang Anda mau, tukar dua baris di bawah.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');

    // Pesanan
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/order/approve/{id}', [AdminController::class, 'approve'])->name('order.approve');
    Route::post('/order/reject/{id}', [AdminController::class, 'reject'])->name('order.reject');

    // Verifikasi Pembayaran
    Route::get('/payments', [PaymentVerificationController::class, 'index'])->name('payments.index');

    // Kado Digital Aktif
    Route::get('generated-websites', [GeneratedWebsiteController::class, 'index'])->name('generated-websites.index');
    Route::get('generated-websites/{generatedWebsite}', [GeneratedWebsiteController::class, 'show'])->name('generated-websites.show');
    Route::patch('generated-websites/{generatedWebsite}/status', [GeneratedWebsiteController::class, 'updateStatus'])->name('generated-websites.status');
    Route::patch('generated-websites/{generatedWebsite}/extend', [GeneratedWebsiteController::class, 'extend'])->name('generated-websites.extend');
    Route::delete('generated-websites/{generatedWebsite}', [GeneratedWebsiteController::class, 'destroy'])->name('generated-websites.destroy');

    // Daftar Pelanggan
    Route::get('users', [CustomerController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [CustomerController::class, 'show'])->name('users.show');


    // ---------- Master Data ----------

    // Templat Kado
    Route::get('templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('templates/create', [TemplateController::class, 'create'])->name('templates.create');
    Route::post('templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::get('templates/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
    Route::put('templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
    Route::patch('templates/{template}/toggle', [TemplateController::class, 'toggle'])->name('templates.toggle');
    Route::delete('templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    // Paket & Harga
    Route::resource('template-packages', TemplatePackageController::class)
        ->except(['show'])
        ->parameters(['template-packages' => 'package']);

    // Kategori Kado (rute toggle HARUS sebelum resource)
    Route::patch('categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
    Route::resource('categories', CategoryController::class)->except(['show']);

    // Versi Templat: sengaja belum dipasang (menu sidebar otomatis tampil "Segera").

    // Metode Pembayaran

Route::resource('payment-settings', PaymentSettingController::class)
    ->except('show')
    ->parameters(['payment-settings' => 'paymentSetting']);

Route::patch('payment-settings/{paymentSetting}/toggle', [PaymentSettingController::class, 'toggle'])
    ->name('payment-settings.toggle');

// di dalam Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(...)
Route::get('/notifications/pending', [AdminNotificationController::class, 'pending'])
    ->name('notifications.pending');

});
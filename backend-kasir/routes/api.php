<?php
// routes/api.php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\OTPController;
use App\Http\Controllers\ForgotPasswordController;

// =========================
// TEST ROUTES
// =========================
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => '🚀 API Backend Kasir Berhasil!',
        'timestamp' => now()->format('Y-m-d H:i:s')
    ]);
});

Route::get('/test-email', function() {
    try {
        $email = "rakhaalrifad.2008@gmail.com"; // Ganti dengan email Anda
        
        Mail::raw('Test email dari KasirApp - ' . now(), function ($message) use ($email) {
            $message->to($email)
                    ->subject('Test Email ' . now()->format('Y-m-d H:i:s'))
                    ->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
        });
        
        return response()->json([
            'success' => true,
            'message' => 'Email test berhasil dikirim ke ' . $email
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal: ' . $e->getMessage()
        ], 500);
    }
});

// =========================
// HEALTH CHECK
// =========================
Route::get('/health', [AuthController::class, 'healthCheck']);

// =========================
// AUTH & REGISTRATION
// =========================
Route::post('/login', [AuthController::class, 'login']);
Route::get('/login', [AuthController::class, 'loginGet']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/check-registration-status', [AuthController::class, 'checkRegistrationStatus']);
Route::post('/check-account-status', [AuthController::class, 'checkAccountStatus']);
Route::post('/unblock-account', [AuthController::class, 'unblockAccount']);

// =========================
// FORGOT PASSWORD - RESET PASSWORD VIA EMAIL OTP
// =========================
Route::prefix('forgot-password')->group(function () {
    Route::post('/send-otp', [ForgotPasswordController::class, 'sendOTP']);
    Route::post('/verify-otp', [ForgotPasswordController::class, 'verifyOTP']);
    Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword']);
    Route::post('/resend-otp', [ForgotPasswordController::class, 'resendOTP']);
    Route::post('/status', [ForgotPasswordController::class, 'checkStatus']);
});

// =========================
// LOGIN WITH OTP VIA WHATSAPP
// =========================
Route::post('/login/otp', [AuthController::class, 'loginWithOTP']);

// =========================
// OTP VIA WHATSAPP - FONNTE (LENGKAP)
// =========================
Route::prefix('otp')->group(function () {
    // Kirim OTP
    Route::post('/send', [OTPController::class, 'sendOTP']);
    
    // Verifikasi OTP
    Route::post('/verify', [OTPController::class, 'verifyOTP']);
    
    // Kirim ulang OTP
    Route::post('/resend', [OTPController::class, 'resendOTP']);
    
    // Reset password via WhatsApp
    Route::post('/reset-password', [OTPController::class, 'resetPasswordWA']);
    
    // Cek status OTP
    Route::post('/status', [OTPController::class, 'checkOTPStatus']);
    
    // Update nomor WhatsApp
    Route::post('/update-phone', [OTPController::class, 'updatePhone']);
    
    // Email OTP (opsional)
    Route::post('/send-email', [OTPController::class, 'sendEmailOTP']);
    Route::post('/verify-email', [OTPController::class, 'verifyOTP']);
});

// =========================
// ADMIN OTP ROUTES (Proxy)
// =========================
Route::prefix('admin')->group(function () {
    Route::post('/send-otp', [AdminController::class, 'sendOTP']);
    Route::post('/verify-otp', [AdminController::class, 'verifyOTP']);
    Route::post('/update-phone', [AdminController::class, 'updatePhone']);
    Route::get('/phone-status', [AdminController::class, 'checkPhoneVerification']);
});

// =========================
// KATEGORI CRUD
// =========================
Route::apiResource('kategori', KategoriController::class)->except(['create', 'edit']);
Route::post('/kategori/{id}/update', [KategoriController::class, 'update']); // Untuk compatibility

// =========================
// PRODUK CRUD
// =========================
Route::apiResource('produk', ProdukController::class)->except(['create', 'edit']);
Route::post('/produk/{id}/update', [ProdukController::class, 'update']); // Untuk compatibility

// SOFT DELETE DAN RESTORE
Route::post('/produk/{id}/soft-delete', [ProdukController::class, 'softDelete']);
Route::post('/produk/{id}/restore', [ProdukController::class, 'restore']);

// PRODUK BY CATEGORY
Route::get('/produk/kategori/{categoryId}', [ProdukController::class, 'getByCategory']);

// =========================
// TRANSAKSI CRUD
// =========================
Route::apiResource('transaksi', TransaksiController::class)->except(['create', 'edit']);
Route::get('/transaksi/my', [TransaksiController::class, 'getMyTransactions']);
Route::get('/transaksi/hari-ini', [TransaksiController::class, 'transaksiHariIni']);
Route::get('/dashboard/stats', [TransaksiController::class, 'getDashboardStats']);
Route::get('/debug/keuntungan', [TransaksiController::class, 'debugKeuntungan']);

// =========================
// LAPORAN ROUTES
// =========================
Route::post('/laporan/bulanan', [TransaksiController::class, 'getLaporanBulanan']);
Route::get('/laporan/bulanan', [TransaksiController::class, 'getLaporanBulananGet']);
Route::get('/laporan/harian', [TransaksiController::class, 'getLaporanHarian']);
Route::get('/laporan/perbandingan', [TransaksiController::class, 'getLaporanPerbandingan']);

// =========================
// ADMIN CRUD & PROFILE
// =========================
Route::apiResource('admin', AdminController::class)->except(['create', 'edit']);

// ROUTES REGISTRATION APPROVAL (Hanya untuk super_admin)
Route::get('/admin/registrations/pending', [AdminController::class, 'getPendingRegistrations']);
Route::post('/admin/registrations/{id}/approve', [AdminController::class, 'approveRegistration']);
Route::post('/admin/registrations/{id}/reject', [AdminController::class, 'rejectRegistration']);
Route::get('/admin/registrations/stats', [AdminController::class, 'getRegistrationStats']);

// =========================
// KASIR ROUTES
// =========================
Route::get('/kasir/laporan', [AdminController::class, 'getKasirForLaporan']);
Route::get('/kasir/all', [AdminController::class, 'getAllKasir']);

// =========================
// PROFILE ROUTES - UNTUK SEMUA USER
// =========================
Route::prefix('profile')->group(function () {
    Route::match(['post', 'put'], '/update', [AdminController::class, 'updateProfile']);
    Route::post('/change-password', [AdminController::class, 'changePassword']);
    Route::post('/upload-photo', [AdminController::class, 'uploadPhoto']);
    Route::get('/current', [AdminController::class, 'getCurrentAdmin']);
});

// =========================
// LEGACY PROFILE ROUTES (FOR COMPATIBILITY)
// =========================
Route::match(['post', 'put'], '/admin/update-profile', [AdminController::class, 'updateProfile']);
Route::get('/get-profile/{id}', [AdminController::class, 'getProfile']);

// =========================
// UPLOAD PHOTO ROUTES
// =========================
Route::post('/admin/upload-photo', [AdminController::class, 'uploadPhoto']);
Route::post('/admin/{id}/upload-photo', [AdminController::class, 'uploadPhoto']);

// =========================
// PASSWORD ROUTES
// =========================
Route::post('/admin/change-password', [AdminController::class, 'changePassword']);

// =========================
// STATUS ACTIONS
// =========================
Route::put('/admin/{id}/activate', [AdminController::class, 'activate']);
Route::put('/admin/{id}/deactivate', [AdminController::class, 'deactivate']);
Route::put('/admin/{id}/block', [AdminController::class, 'blockAdmin']);
Route::post('/admin/{id}/reset-password', [AdminController::class, 'resetPassword']);

// =========================
// CURRENT ADMIN
// =========================
Route::get('/admin/current', [AdminController::class, 'getCurrentAdmin']);

// =========================
// DEBUG ROUTES
// =========================
Route::get('/debug-transaksi', function() {
    return response()->json([
        'success' => true,
        'message' => 'Debug route works!',
        'timestamp' => now()
    ]);
});

Route::get('/debug-cache/{email}', function($email) {
    $forgot = Cache::get('forgot_' . $email);
    $verify = Cache::get('verify_' . $email);
    
    return response()->json([
        'success' => true,
        'forgot_cache' => $forgot,
        'verify_cache' => $verify,
        'forgot_exists' => !is_null($forgot),
        'verify_exists' => !is_null($verify),
        'cache_driver' => env('CACHE_DRIVER'),
        'cache_file_path' => storage_path('framework/cache/data')
    ]);
});

Route::get('/debug-fonnte', function() {
    try {
        $fonnteToken = env('FONNTE_TOKEN');
        $fonnteUrl = env('FONNTE_URL', 'https://api.fonnte.com');
        
        return response()->json([
            'success' => true,
            'fonnte_token_exists' => !empty($fonnteToken),
            'fonnte_token_prefix' => substr($fonnteToken, 0, 5) . '...',
            'fonnte_url' => $fonnteUrl,
            'fonnte_configured' => !empty($fonnteToken)
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
});

Route::get('/list-routes', function() {
    $routes = [];
    foreach (Route::getRoutes() as $route) {
        if (strpos($route->uri(), 'api/') === 0) {
            $routes[] = [
                'method' => implode('|', $route->methods()),
                'uri' => $route->uri(),
                'name' => $route->getName()
            ];
        }
    }
    return response()->json([
        'success' => true,
        'total' => count($routes),
        'routes' => $routes
    ]);
});

// =========================
// DEBUG FORGOT PASSWORD
// =========================
Route::get('/debug-forgot', function() {
    try {
        // Cek koneksi database
        $db = DB::connection()->getPdo();
        
        // Cek tabel admin
        $admin = DB::table('admin')->first();
        
        return response()->json([
            'success' => true,
            'database' => 'connected',
            'table_admin' => $admin ? 'ada' : 'kosong',
            'mail_config' => [
                'MAIL_MAILER' => env('MAIL_MAILER'),
                'MAIL_HOST' => env('MAIL_HOST'),
                'MAIL_PORT' => env('MAIL_PORT'),
                'MAIL_USERNAME' => env('MAIL_USERNAME'),
                'MAIL_FROM_ADDRESS' => env('MAIL_FROM_ADDRESS'),
                'MAIL_ENCRYPTION' => env('MAIL_ENCRYPTION')
            ],
            'fonnte_config' => [
                'FONNTE_TOKEN_EXISTS' => !empty(env('FONNTE_TOKEN')),
                'FONNTE_URL' => env('FONNTE_URL', 'https://api.fonnte.com')
            ],
            'cache_driver' => env('CACHE_DRIVER'),
            'app_env' => env('APP_ENV'),
            'app_debug' => env('APP_DEBUG')
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ], 500);
    }
});

// =========================
// FALLBACK - 404 HANDLER
// =========================
Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => 'Endpoint tidak ditemukan',
        'available_endpoints' => [
            // TEST
            'GET /api/test' => 'Test API',
            'GET /api/test-email' => 'Test kirim email',
            'GET /api/debug-forgot' => 'Debug forgot password',
            'GET /api/debug-fonnte' => 'Debug Fonnte config',
            'GET /api/debug-cache/{email}' => 'Debug cache',
            'GET /api/list-routes' => 'List semua routes',
            
            // AUTH
            'POST /api/login' => 'Login dengan email dan password',
            'POST /api/logout' => 'Logout',
            'POST /api/register' => 'Registrasi kasir baru',
            'POST /api/check-account-status' => 'Cek status akun',
            
            // FORGOT PASSWORD (EMAIL)
            'POST /api/forgot-password/send-otp' => 'Kirim OTP reset password ke email',
            'POST /api/forgot-password/verify-otp' => 'Verifikasi OTP reset password (email)',
            'POST /api/forgot-password/reset-password' => 'Reset password baru via email',
            'POST /api/forgot-password/resend-otp' => 'Kirim ulang OTP email',
            'POST /api/forgot-password/status' => 'Cek status OTP email',
            
            // WHATSAPP OTP (FONNTE)
            'POST /api/otp/send' => 'Kirim OTP via WhatsApp (Fonnte)',
            'POST /api/otp/verify' => 'Verifikasi OTP WhatsApp',
            'POST /api/otp/resend' => 'Kirim ulang OTP WhatsApp',
            'POST /api/otp/reset-password' => 'Reset password via WhatsApp',
            'POST /api/otp/status' => 'Cek status OTP WhatsApp',
            'POST /api/otp/update-phone' => 'Update nomor WhatsApp',
            
            // OTP LAINNYA
            'POST /api/otp/send-email' => 'Kirim OTP Email (verifikasi email)',
            'POST /api/otp/verify-email' => 'Verifikasi OTP Email',
            
            // CRUD
            'GET /api/kategori' => 'List kategori',
            'POST /api/kategori' => 'Tambah kategori',
            'GET /api/produk' => 'List produk',
            'POST /api/produk' => 'Tambah produk',
            'POST /api/transaksi' => 'Simpan transaksi',
            'GET /api/transaksi/hari-ini' => 'Data transaksi hari ini',
            
            // LAPORAN
            'POST /api/laporan/bulanan' => 'Laporan bulanan',
            'GET /api/laporan/harian' => 'Laporan harian',
            
            // PROFILE
            'POST /api/profile/update' => 'Update profil',
            'POST /api/profile/change-password' => 'Ubah password',
            'POST /api/profile/upload-photo' => 'Upload foto profil',
            'GET /api/profile/current' => 'Data profil saat ini',
            
            // ADMIN
            'GET /api/admin' => 'List semua admin (super_admin only)',
            'GET /api/admin/registrations/pending' => 'List pendaftaran pending',
            'POST /api/admin/registrations/{id}/approve' => 'Setujui pendaftaran',
            'POST /api/admin/registrations/{id}/reject' => 'Tolak pendaftaran',
            'PUT /api/admin/{id}/activate' => 'Aktifkan admin (reset login attempts)',
            'PUT /api/admin/{id}/deactivate' => 'Nonaktifkan admin',
            'PUT /api/admin/{id}/block' => 'Blokir admin',
            'POST /api/admin/{id}/reset-password' => 'Reset password admin'
        ]
    ], 404);
});
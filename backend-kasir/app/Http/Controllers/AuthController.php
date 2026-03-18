<?php
// app/Http/Controllers/AuthController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    /**
     * LOGIN - FIXED & IMPROVED VERSION
     */
    public function login(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('🔄 LOGIN REQUEST RECEIVED', [
                'email' => $request->email,
                'level_requested' => $request->level,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            $validator = Validator::make($request->all(), [
                'email' => 'required|email|max:255',
                'password' => 'required|string|min:6|max:12',
                'level' => 'sometimes|in:super_admin,kasir'
            ], [
                'email.required' => 'Email harus diisi',
                'email.email' => 'Format email tidak valid',
                'email.max' => 'Email maksimal 255 karakter',
                'password.required' => 'Password harus diisi',
                'password.min' => 'Password minimal 6 karakter',
                'password.max' => 'Password maksimal 12 karakter',
                'level.in' => 'Level harus super_admin atau kasir'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $email = strtolower(trim($request->email));
            $password = $request->password;
            $requestedLevel = $request->level;

            $admin = DB::table('admin')
                ->where('email', $email)
                ->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak ditemukan'
                ], 401);
            }

            if ($requestedLevel && $admin->level !== $requestedLevel) {
                $levelDisplay = $admin->level === 'super_admin' ? 'Super Admin' : 'Kasir';
                return response()->json([
                    'success' => false,
                    'message' => "Level tidak sesuai. Akun ini adalah {$levelDisplay}"
                ], 401);
            }

            if ($admin->status === 'blokir') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda telah diblokir. Silakan hubungi administrator.',
                    'is_blocked' => true
                ], 401);
            }

            if ($admin->status === 'off') {
                if ($admin->level === 'kasir') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun Anda sedang menunggu persetujuan administrator.',
                        'is_pending' => true
                    ], 401);
                }
                
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
                    'is_inactive' => true
                ], 401);
            }

            if ($password !== $admin->password) {
                $newAttempts = ($admin->login_attemps ?? 0) + 1;

                DB::table('admin')
                    ->where('id', $admin->id)
                    ->update([
                        'login_attemps' => $newAttempts,
                        'updated_at' => now()
                    ]);

                if ($newAttempts >= 3 && $admin->level === 'kasir') {
                    DB::table('admin')
                        ->where('id', $admin->id)
                        ->update(['status' => 'blokir']);
                    
                    DB::commit();
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun Anda telah diblokir karena 3 kali percobaan login gagal.',
                        'is_blocked' => true
                    ], 401);
                }

                DB::commit();

                return response()->json([
                    'success' => false,
                    'message' => "Password salah. Percobaan {$newAttempts}/3."
                ], 401);
            }

            DB::table('admin')
                ->where('id', $admin->id)
                ->update([
                    'login_attemps' => 0,
                    'last_login' => now(),
                    'updated_at' => now()
                ]);

            DB::commit();

            $token = $this->generateAuthToken($admin->id, $admin->level);

            $userData = [
                'id' => $admin->id,
                'username' => $admin->username,
                'email' => $admin->email,
                'level' => $admin->level,
                'gambar' => $admin->gambar,
                'status' => $admin->status,
                'phone' => $admin->phone ? $this->maskPhoneNumber($admin->phone) : null,
                'login_attemps' => 0,
                'last_login' => now()->toISOString(),
                'created_at' => $admin->created_at,
                'updated_at' => $admin->updated_at
            ];

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil!',
                'data' => [
                    'user' => $userData,
                    'token' => $token,
                    'redirect_to' => $admin->level === 'super_admin' ? '/dashboard/admin' : '/dashboard/kasir'
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('💥 LOGIN ERROR', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server. Silakan coba lagi.'
            ], 500);
        }
    }

    /**
     * ✅ REGISTER - FIXED
     */
    public function register(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('🆕 REGISTRATION REQUEST RECEIVED', [
                'username' => $request->username,
                'email' => $request->email,
                'phone' => $request->phone,
                'has_gambar' => $request->has('gambar') && $request->gambar !== null,
                'ip' => $request->ip()
            ]);

            $validator = Validator::make($request->all(), [
                'username' => 'required|min:3|max:255|unique:admin,username',
                'password' => 'required|min:6|max:10',
                'confirm_password' => 'required|same:password',
                'email' => 'required|email|max:255|unique:admin,email',
                'phone' => 'required|string|max:20|unique:admin,phone',
                'gambar' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $username = trim($request->username);
            $email = strtolower(trim($request->email));
            $password = $request->password;
            $phone = $this->formatPhoneNumber($request->phone);
            $gambar = $request->gambar;

            $adminData = [
                'username' => $username,
                'password' => $password,
                'email' => $email,
                'phone' => $phone,
                'level' => 'kasir',
                'status' => 'off',
                'login_attemps' => 0,
                'gambar' => $gambar,
                'created_at' => now(),
                'updated_at' => now()
            ];

            Log::info("📝 INSERTING KASIR DATA", $adminData);

            $adminId = DB::table('admin')->insertGetId($adminData);
            $admin = DB::table('admin')->where('id', $adminId)->first();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pendaftaran berhasil! Akun Anda menunggu persetujuan administrator.',
                'data' => [
                    'id' => $admin->id,
                    'username' => $admin->username,
                    'email' => $admin->email,
                    'phone' => $this->maskPhoneNumber($admin->phone),
                    'status' => $admin->status,
                    'level' => $admin->level,
                    'gambar' => $admin->gambar,
                    'requires_approval' => true
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('💥 REGISTRATION ERROR', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * LOGIN WITH OTP VIA WHATSAPP - FIXED
     */
    public function loginWithOTP(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('📱 LOGIN WITH OTP REQUEST', [
                'phone' => $request->phone
            ]);

            $validator = Validator::make($request->all(), [
                'phone' => 'required|string|max:20',
                'otp_code' => 'required|string|size:6'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $phone = $this->formatPhoneNumber($request->phone);
            $otpCode = $request->otp_code;

            $admin = DB::table('admin')
                ->where('phone', $phone)
                ->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor WhatsApp tidak terdaftar'
                ], 401);
            }

            if ($admin->status === 'blokir') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda telah diblokir. Silakan hubungi administrator.'
                ], 401);
            }

            if ($admin->status === 'off') {
                if ($admin->level === 'kasir') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun Anda sedang menunggu persetujuan administrator.'
                    ], 401);
                }
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda sedang dinonaktifkan.'
                ], 401);
            }

            $cachedData = Cache::get('otp_login_' . $phone);
            
            if (!$cachedData || $cachedData['otp'] !== $otpCode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP tidak valid'
                ], 401);
            }

            if (Carbon::now()->gt($cachedData['expires_at'])) {
                Cache::forget('otp_login_' . $phone);
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP sudah kadaluarsa'
                ], 401);
            }

            DB::table('admin')
                ->where('id', $admin->id)
                ->update([
                    'login_attemps' => 0,
                    'last_login' => now(),
                    'updated_at' => now()
                ]);

            Cache::forget('otp_login_' . $phone);
            DB::commit();

            $token = $this->generateAuthToken($admin->id, $admin->level);

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil!',
                'data' => [
                    'user' => [
                        'id' => $admin->id,
                        'username' => $admin->username,
                        'email' => $admin->email,
                        'level' => $admin->level,
                        'gambar' => $admin->gambar,
                        'status' => $admin->status,
                        'phone' => $this->maskPhoneNumber($admin->phone),
                        'last_login' => now()->toISOString()
                    ],
                    'token' => $token
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 LOGIN WITH OTP ERROR', ['message' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server.'
            ], 500);
        }
    }

    /**
     * LOGOUT
     */
    public function logout(Request $request)
    {
        try {
            $adminId = $request->header('X-Admin-ID');
            
            Log::info('🚪 LOGOUT REQUEST', ['admin_id' => $adminId]);

            if ($adminId) {
                DB::table('admin')
                    ->where('id', $adminId)
                    ->update(['updated_at' => now()]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Logout berhasil',
                'timestamp' => now()->format('Y-m-d H:i:s')
            ]);

        } catch (\Exception $e) {
            Log::error('💥 LOGOUT ERROR', ['message' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat logout'
            ], 500);
        }
    }

    /**
     * CHECK ACCOUNT STATUS - FIXED
     */
    public function checkAccountStatus(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak valid'
                ], 400);
            }

            $email = strtolower(trim($request->email));

            $admin = DB::table('admin')
                ->where('email', $email)
                ->select('id', 'username', 'email', 'phone', 'level', 'status', 'login_attemps', 'gambar')
                ->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak ditemukan'
                ], 404);
            }

            $remainingAttempts = 3 - ($admin->login_attemps ?? 0);
            $isKasirPending = $admin->status === 'off' && $admin->level === 'kasir';

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $admin->id,
                    'username' => $admin->username,
                    'email' => $admin->email,
                    'phone' => $admin->phone ? $this->maskPhoneNumber($admin->phone) : null,
                    'level' => $admin->level,
                    'status' => $admin->status,
                    'login_attemps' => $admin->login_attemps,
                    'gambar' => $admin->gambar,
                    'is_blocked' => $admin->status === 'blokir',
                    'is_inactive' => $admin->status === 'off',
                    'is_pending' => $isKasirPending,
                    'remaining_attempts' => max(0, $remainingAttempts),
                    'max_attempts' => 3
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('💥 CHECK ACCOUNT STATUS ERROR', ['message' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server.'
            ], 500);
        }
    }

    /**
     * RESET PASSWORD
     */
    public function resetPassword(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('🔄 RESET PASSWORD REQUEST', ['email' => $request->email]);

            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'newPassword' => 'required|min:6|max:10',
                'confirm_password' => 'required|same:newPassword'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $email = strtolower(trim($request->email));
            $newPassword = $request->newPassword;

            $admin = DB::table('admin')
                ->where('email', $email)
                ->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak ditemukan'
                ], 404);
            }

            DB::table('admin')
                ->where('id', $admin->id)
                ->update([
                    'password' => $newPassword,
                    'login_attemps' => 0,
                    'status' => 'on',
                    'updated_at' => now()
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil direset! Silakan login dengan password baru.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 RESET PASSWORD ERROR', ['message' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server.'
            ], 500);
        }
    }

    /**
     * CHECK REGISTRATION STATUS - FIXED
     */
    public function checkRegistrationStatus(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak valid'
                ], 400);
            }

            $email = strtolower(trim($request->email));

            $admin = DB::table('admin')
                ->where('email', $email)
                ->where('level', 'kasir')
                ->select('id', 'username', 'email', 'phone', 'status', 'level', 'gambar', 'created_at')
                ->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pendaftaran tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $admin->id,
                    'username' => $admin->username,
                    'email' => $admin->email,
                    'phone' => $admin->phone ? $this->maskPhoneNumber($admin->phone) : null,
                    'status' => $admin->status,
                    'level' => $admin->level,
                    'gambar' => $admin->gambar,
                    'is_approved' => $admin->status === 'on',
                    'is_pending' => $admin->status === 'off',
                    'is_blocked' => $admin->status === 'blokir'
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('💥 CHECK REGISTRATION STATUS ERROR', ['message' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server.'
            ], 500);
        }
    }

    /**
     * UNBLOCK ACCOUNT
     */
    public function unblockAccount(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak valid'
                ], 400);
            }

            $email = strtolower(trim($request->email));

            $admin = DB::table('admin')
                ->where('email', $email)
                ->first();

            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak ditemukan'
                ], 404);
            }

            if ($admin->status !== 'blokir') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun tidak dalam status terblokir'
                ], 400);
            }

            DB::table('admin')
                ->where('id', $admin->id)
                ->update([
                    'status' => 'on',
                    'login_attemps' => 0,
                    'updated_at' => now()
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil diaktifkan kembali. Silakan login.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 UNBLOCK ACCOUNT ERROR', ['message' => $e->getMessage()]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server.'
            ], 500);
        }
    }

    /**
     * LOGIN GET - FOR TESTING
     */
    public function loginGet()
    {
        return response()->json([
            'success' => true,
            'message' => 'Auth API Ready - Use POST method for login',
            'endpoints' => [
                'POST /api/login' => 'Login dengan email dan password',
                'POST /api/register' => 'Registrasi akun kasir baru (dengan nomor telepon)',
                'POST /api/check-account-status' => 'Cek status akun',
                'POST /api/check-registration-status' => 'Cek status registrasi',
                'POST /api/unblock-account' => 'Unblock akun'
            ],
            'timestamp' => now()->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * GENERATE AUTH TOKEN
     */
    private function generateAuthToken($adminId, $level)
    {
        $timestamp = time();
        $random = Str::random(16);
        return "kasir_app_{$level}_{$adminId}_{$timestamp}_{$random}";
    }

    /**
     * FORMAT PHONE NUMBER - INDONESIA
     */
    private function formatPhoneNumber($phone)
    {
        if (!$phone) return null;
        
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (substr($phone, 0, 1) === '0') {
            return '62' . substr($phone, 1);
        }
        if (substr($phone, 0, 1) === '8') {
            return '62' . $phone;
        }
        if (substr($phone, 0, 2) === '62') {
            return $phone;
        }
        return $phone;
    }

    /**
     * MASK PHONE NUMBER
     */
    private function maskPhoneNumber($phone)
    {
        if (!$phone) return null;
        
        if (strlen($phone) <= 6) {
            return substr($phone, 0, 2) . '****' . substr($phone, -2);
        }
        
        $first = substr($phone, 0, 4);
        $last = substr($phone, -3);
        $masked = str_repeat('*', strlen($phone) - 7);
        
        return $first . $masked . $last;
    }

    /**
     * HEALTH CHECK - FIXED
     */
    public function healthCheck()
    {
        try {
            DB::select('SELECT 1');
            
            $adminCount = DB::table('admin')->count();
            $pendingKasir = DB::table('admin')->where('level', 'kasir')->where('status', 'off')->count();

            return response()->json([
                'success' => true,
                'message' => 'Auth Service Healthy',
                'data' => [
                    'database' => 'connected',
                    'total_admins' => $adminCount,
                    'pending_kasir' => $pendingKasir,
                    'timestamp' => now()->format('Y-m-d H:i:s')
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Service Unhealthy',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
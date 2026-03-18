<?php
// app/Http/Controllers/ForgotPasswordController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class ForgotPasswordController extends Controller
{
    /**
     * KIRIM OTP KE EMAIL
     */
    public function sendOTP(Request $request)
    {
        try {
            Log::info('📧 FORGOT PASSWORD - SEND OTP', ['email' => $request->email]);

            // Validasi email
            $validator = Validator::make($request->all(), [
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak valid'
                ], 400);
            }

            $email = $request->email;

            // Cek apakah email terdaftar di tabel admin
            $admin = DB::table('admin')->where('email', $email)->first();

            if (!$admin) {
                Log::warning('❌ Email tidak terdaftar: ' . $email);
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak terdaftar dalam sistem'
                ], 404);
            }

            // Cek status akun
            if ($admin->status === 'blokir') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda telah diblokir. Silakan hubungi administrator.'
                ], 403);
            }

            // Generate OTP 6 digit
            $otpCode = sprintf("%06d", mt_rand(1, 999999));
            
            Log::info('✅ OTP Generated', [
                'email' => $email,
                'otp' => $otpCode,
                'username' => $admin->username
            ]);

            // Simpan OTP di cache (berlaku 15 menit)
            Cache::put('forgot_' . $email, [
                'otp' => $otpCode,
                'expires_at' => Carbon::now()->addMinutes(15),
                'attempts' => 0
            ], now()->addMinutes(15));

            // Kirim email
            try {
                $data = [
                    'otp' => $otpCode,
                    'username' => $admin->username,
                    'email' => $email,
                    'year' => date('Y')
                ];

                Mail::send('emails.forgot-otp', $data, function ($message) use ($email, $admin) {
                    $message->to($email, $admin->username)
                            ->subject('🔐 Kode OTP Reset Password - KasirPro')
                            ->from(env('MAIL_FROM_ADDRESS', 'noreply@kasirpro.com'), env('MAIL_FROM_NAME', 'KasirPro'));
                });

                Log::info('📨 Email OTP berhasil dikirim', ['email' => $email]);

                // Mask email untuk response
                $emailParts = explode('@', $email);
                $maskedEmail = substr($emailParts[0], 0, 2) . '***@' . $emailParts[1];

                return response()->json([
                    'success' => true,
                    'message' => 'Kode OTP berhasil dikirim ke email Anda',
                    'data' => [
                        'email' => $maskedEmail,
                        'expires_in' => 15
                    ]
                ]);

            } catch (\Exception $mailError) {
                Log::error('❌ Gagal kirim email: ' . $mailError->getMessage());
                
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim email. ' . $mailError->getMessage()
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('💥 ForgotPassword Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * VERIFIKASI OTP
     */
    public function verifyOTP(Request $request)
    {
        try {
            Log::info('🔐 VERIFY OTP', ['email' => $request->email, 'otp' => $request->otp_code]);

            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'otp_code' => 'required|string|size:6'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 400);
            }

            $email = $request->email;
            $otpCode = $request->otp_code;

            // Ambil OTP dari cache
            $cachedData = Cache::get('forgot_' . $email);

            if (!$cachedData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP tidak ditemukan atau sudah kadaluarsa'
                ], 400);
            }

            // Cek percobaan
            $cachedData['attempts'] = ($cachedData['attempts'] ?? 0) + 1;
            Cache::put('forgot_' . $email, $cachedData, now()->addMinutes(15));

            if ($cachedData['attempts'] > 5) {
                Cache::forget('forgot_' . $email);
                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan. Silakan kirim ulang OTP.'
                ], 429);
            }

            // Cek OTP
            if ($cachedData['otp'] !== $otpCode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP tidak valid. Sisa percobaan: ' . (5 - $cachedData['attempts'])
                ], 400);
            }

            // Cek kadaluarsa
            if (Carbon::now()->gt($cachedData['expires_at'])) {
                Cache::forget('forgot_' . $email);
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP sudah kadaluarsa'
                ], 400);
            }

            // Generate token verifikasi
            $verifyToken = md5($email . time() . rand(1000, 9999));
            Cache::put('verify_' . $email, [
                'token' => $verifyToken,
                'expires_at' => Carbon::now()->addMinutes(15)
            ], now()->addMinutes(15));

            Log::info('✅ OTP Valid', ['email' => $email, 'verify_token' => $verifyToken]);

            return response()->json([
                'success' => true,
                'message' => 'OTP valid',
                'data' => [
                    'verify_token' => $verifyToken,
                    'expires_in' => 15
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('💥 Verify OTP Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server'
            ], 500);
        }
    }

    /**
     * RESET PASSWORD
     */
    public function resetPassword(Request $request)
    {
        try {
            Log::info('🔄 RESET PASSWORD', ['email' => $request->email]);

            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'otp_code' => 'required|string|size:6',
                'verify_token' => 'required|string',
                'new_password' => 'required|string|min:6|max:10',
                'confirm_password' => 'required|same:new_password'
            ], [
                'new_password.min' => 'Password minimal 6 karakter',
                'new_password.max' => 'Password maksimal 10 karakter',
                'confirm_password.same' => 'Konfirmasi password tidak cocok'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $email = $request->email;
            $otpCode = $request->otp_code;
            $verifyToken = $request->verify_token;
            $newPassword = $request->new_password;

            // Verifikasi token
            $cachedToken = Cache::get('verify_' . $email);
            if (!$cachedToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token verifikasi tidak ditemukan atau sudah expired'
                ], 400);
            }

            // Cek apakah token valid
            if (!isset($cachedToken['token']) || $cachedToken['token'] !== $verifyToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token verifikasi tidak valid'
                ], 400);
            }

            // Cek kadaluarsa token
            if (Carbon::now()->gt($cachedToken['expires_at'])) {
                Cache::forget('verify_' . $email);
                return response()->json([
                    'success' => false,
                    'message' => 'Token verifikasi sudah kadaluarsa'
                ], 400);
            }

            // Verifikasi OTP
            $cachedOTP = Cache::get('forgot_' . $email);
            if (!$cachedOTP) {
                return response()->json([
                    'success' => false,
                    'message' => 'OTP tidak ditemukan'
                ], 400);
            }

            if ($cachedOTP['otp'] !== $otpCode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP tidak valid'
                ], 400);
            }

            // Cek apakah email masih ada di database
            $admin = DB::table('admin')->where('email', $email)->first();
            if (!$admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email tidak ditemukan'
                ], 404);
            }

            // Update password di database
            $updated = DB::table('admin')
                ->where('email', $email)
                ->update([
                    'password' => $newPassword,
                    'login_attemps' => 0,
                    'status' => 'on',
                    'updated_at' => now()
                ]);

            if (!$updated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal update password'
                ], 500);
            }

            // Hapus cache
            Cache::forget('forgot_' . $email);
            Cache::forget('verify_' . $email);

            Log::info('✅ Password berhasil direset', ['email' => $email]);

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil direset. Silakan login dengan password baru.'
            ]);

        } catch (\Exception $e) {
            Log::error('💥 Reset Password Error: ' . $e->getMessage());
            Log::error('💥 Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * KIRIM ULANG OTP
     */
    public function resendOTP(Request $request)
    {
        return $this->sendOTP($request);
    }

    /**
     * CEK STATUS OTP
     */
    public function checkStatus(Request $request)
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

            $email = $request->email;
            $cachedData = Cache::get('forgot_' . $email);

            if (!$cachedData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada OTP aktif'
                ], 404);
            }

            $isExpired = Carbon::now()->gt($cachedData['expires_at']);
            
            if ($isExpired) {
                Cache::forget('forgot_' . $email);
                return response()->json([
                    'success' => false,
                    'message' => 'OTP sudah kadaluarsa'
                ], 400);
            }

            $remainingTime = Carbon::now()->diffInSeconds($cachedData['expires_at'], false);
            
            // Mask email
            $emailParts = explode('@', $email);
            $maskedEmail = substr($emailParts[0], 0, 2) . '***@' . $emailParts[1];

            return response()->json([
                'success' => true,
                'data' => [
                    'email' => $maskedEmail,
                    'remaining_seconds' => max(0, $remainingTime),
                    'remaining_minutes' => ceil(max(0, $remainingTime) / 60),
                    'attempts' => $cachedData['attempts'] ?? 0,
                    'max_attempts' => 5
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('💥 Check Status Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server'
            ], 500);
        }
    }
}
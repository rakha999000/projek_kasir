<?php
// app/Http/Controllers/OTPController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\FonnteService;
use Carbon\Carbon;

class OTPController extends Controller
{
    protected $fonnte;

    public function __construct(FonnteService $fonnte)
    {
        $this->fonnte = $fonnte;
    }

    /**
     * KIRIM OTP VIA WHATSAPP
     */
    public function sendOTP(Request $request)
    {
        try {
            Log::info('📱 SEND OTP WA REQUEST', ['phone' => $request->phone]);

            $validator = Validator::make($request->all(), [
                'phone' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor WhatsApp harus diisi'
                ], 400);
            }

            $phone = $this->formatPhoneNumber($request->phone);

            // Cek apakah nomor terdaftar di admin
            $admin = DB::table('admin')->where('phone', $phone)->first();

            if (!$admin) {
                Log::warning('❌ Nomor tidak terdaftar', ['phone' => $phone]);
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor WhatsApp tidak terdaftar'
                ], 404);
            }

            // Generate OTP
            $otpCode = sprintf("%06d", mt_rand(1, 999999));

            // Simpan di cache
            Cache::put('wa_otp_' . $phone, [
                'otp' => $otpCode,
                'expires_at' => Carbon::now()->addMinutes(15),
                'attempts' => 0,
                'admin_id' => $admin->id
            ], now()->addMinutes(15));

            // Kirim via Fonnte
            $result = $this->fonnte->sendOTP($phone, $otpCode);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], 500);
            }

            // Mask nomor untuk response
            $maskedPhone = $this->maskPhoneNumber($phone);

            Log::info('✅ OTP WA berhasil dikirim', [
                'phone' => $phone,
                'otp' => $otpCode
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Kode OTP berhasil dikirim ke WhatsApp',
                'data' => [
                    'phone' => $maskedPhone,
                    'expires_in' => 15
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('💥 Send OTP WA Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * VERIFIKASI OTP VIA WHATSAPP
     */
    public function verifyOTP(Request $request)
    {
        try {
            Log::info('🔐 VERIFY OTP WA REQUEST', [
                'phone' => $request->phone,
                'otp' => $request->otp_code
            ]);

            $validator = Validator::make($request->all(), [
                'phone' => 'required|string',
                'otp_code' => 'required|string|size:6'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal'
                ], 400);
            }

            $phone = $this->formatPhoneNumber($request->phone);
            $otpCode = $request->otp_code;

            // Ambil dari cache
            $cachedData = Cache::get('wa_otp_' . $phone);

            if (!$cachedData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP tidak ditemukan atau sudah kadaluarsa'
                ], 400);
            }

            // Cek percobaan
            $cachedData['attempts'] = ($cachedData['attempts'] ?? 0) + 1;
            Cache::put('wa_otp_' . $phone, $cachedData, now()->addMinutes(15));

            if ($cachedData['attempts'] > 5) {
                Cache::forget('wa_otp_' . $phone);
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
                Cache::forget('wa_otp_' . $phone);
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP sudah kadaluarsa'
                ], 400);
            }

            // Generate token verifikasi
            $verifyToken = md5($phone . time() . rand(1000, 9999));
            Cache::put('wa_verify_' . $phone, [
                'token' => $verifyToken,
                'expires_at' => Carbon::now()->addMinutes(15),
                'admin_id' => $cachedData['admin_id']
            ], now()->addMinutes(15));

            // Hapus OTP dari cache (sudah diverifikasi)
            Cache::forget('wa_otp_' . $phone);

            Log::info('✅ OTP WA Valid', [
                'phone' => $phone,
                'verify_token' => $verifyToken
            ]);

            return response()->json([
                'success' => true,
                'message' => 'OTP valid',
                'data' => [
                    'verify_token' => $verifyToken,
                    'expires_in' => 15
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('💥 Verify OTP WA Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server'
            ], 500);
        }
    }

    /**
     * RESET PASSWORD VIA WHATSAPP
     */
    public function resetPasswordWA(Request $request)
    {
        DB::beginTransaction();
        try {
            Log::info('🔄 RESET PASSWORD WA REQUEST', ['phone' => $request->phone]);

            $validator = Validator::make($request->all(), [
                'phone' => 'required|string',
                'otp_code' => 'required|string|size:6',
                'verify_token' => 'required|string',
                'new_password' => 'required|string|min:6|max:10',
                'confirm_password' => 'required|same:new_password'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $phone = $this->formatPhoneNumber($request->phone);
            $otpCode = $request->otp_code;
            $verifyToken = $request->verify_token;
            $newPassword = $request->new_password;

            // Verifikasi token
            $cachedToken = Cache::get('wa_verify_' . $phone);
            if (!$cachedToken || $cachedToken['token'] !== $verifyToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token verifikasi tidak valid'
                ], 400);
            }

            if (Carbon::now()->gt($cachedToken['expires_at'])) {
                Cache::forget('wa_verify_' . $phone);
                return response()->json([
                    'success' => false,
                    'message' => 'Token verifikasi sudah kadaluarsa'
                ], 400);
            }

            // Update password di database
            $updated = DB::table('admin')
                ->where('id', $cachedToken['admin_id'])
                ->update([
                    'password' => $newPassword,
                    'login_attemps' => 0,
                    'status' => 'on',
                    'updated_at' => now()
                ]);

            if (!$updated) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal update password'
                ], 500);
            }

            // Hapus cache
            Cache::forget('wa_verify_' . $phone);

            DB::commit();

            Log::info('✅ Password WA berhasil direset', ['phone' => $phone]);

            return response()->json([
                'success' => true,
                'message' => 'Password berhasil direset. Silakan login dengan password baru.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('💥 Reset Password WA Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server'
            ], 500);
        }
    }

    /**
     * KIRIM ULANG OTP VIA WHATSAPP
     */
    public function resendOTP(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'phone' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor WhatsApp harus diisi'
                ], 400);
            }

            $phone = $this->formatPhoneNumber($request->phone);
            
            // Hapus OTP lama
            Cache::forget('wa_otp_' . $phone);
            
            // Kirim ulang
            return $this->sendOTP($request);

        } catch (\Exception $e) {
            Log::error('Resend OTP WA Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim ulang OTP'
            ], 500);
        }
    }

    /**
     * CEK STATUS OTP WHATSAPP
     */
    public function checkOTPStatus(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'phone' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor WhatsApp harus diisi'
                ], 400);
            }

            $phone = $this->formatPhoneNumber($request->phone);
            $cachedData = Cache::get('wa_otp_' . $phone);

            if (!$cachedData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada OTP aktif'
                ], 404);
            }

            $isExpired = Carbon::now()->gt($cachedData['expires_at']);
            
            if ($isExpired) {
                Cache::forget('wa_otp_' . $phone);
                return response()->json([
                    'success' => false,
                    'message' => 'OTP sudah kadaluarsa'
                ], 400);
            }

            $remainingTime = Carbon::now()->diffInSeconds($cachedData['expires_at'], false);

            return response()->json([
                'success' => true,
                'data' => [
                    'phone' => $this->maskPhoneNumber($phone),
                    'remaining_seconds' => max(0, $remainingTime),
                    'remaining_minutes' => ceil(max(0, $remainingTime) / 60),
                    'attempts' => $cachedData['attempts'] ?? 0,
                    'max_attempts' => 5
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Check OTP Status Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server'
            ], 500);
        }
    }

    /**
     * UPDATE NOMOR WHATSAPP
     */
    public function updatePhone(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = Validator::make($request->all(), [
                'admin_id' => 'required|integer',
                'new_phone' => 'required|string|unique:admin,phone',
                'otp_code' => 'required|string|size:6'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $adminId = $request->admin_id;
            $newPhone = $this->formatPhoneNumber($request->new_phone);
            $otpCode = $request->otp_code;

            // Verifikasi OTP
            $cachedData = Cache::get('wa_otp_' . $newPhone);
            if (!$cachedData || $cachedData['otp'] !== $otpCode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode OTP tidak valid'
                ], 400);
            }

            // Update nomor di database
            DB::table('admin')
                ->where('id', $adminId)
                ->update([
                    'phone' => $newPhone,
                    'phone_verified' => 1,
                    'updated_at' => now()
                ]);

            // Hapus cache
            Cache::forget('wa_otp_' . $newPhone);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Nomor WhatsApp berhasil diperbarui'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Phone Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server'
            ], 500);
        }
    }

    /**
     * FORMAT NOMOR TELEPON
     */
    private function formatPhoneNumber($phone)
    {
        if (!$phone) return null;
        
        // Hapus semua karakter non-digit
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Jika diawali 0, ganti dengan 62
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }
        
        // Jika diawali 8, tambah 62
        if (substr($phone, 0, 1) === '8') {
            $phone = '62' . $phone;
        }
        
        return $phone;
    }

    /**
     * MASK NOMOR TELEPON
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
}
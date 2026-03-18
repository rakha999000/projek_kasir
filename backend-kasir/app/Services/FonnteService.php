<?php
// app/Services/FonnteService.php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteService
{
    protected $token;
    protected $url;

    public function __construct()
    {
        $this->token = env('FONNTE_TOKEN');
        $this->url = env('FONNTE_URL', 'https://api.fonnte.com');
    }

    /**
     * Kirim OTP via WhatsApp
     */
    public function sendOTP($phone, $otp)
    {
        try {
            Log::info('📤 Mengirim OTP via Fonnte', [
                'phone' => $phone,
                'otp' => $otp
            ]);

            $message = $this->buildOTPMessage($otp);

            $response = Http::withHeaders([
                'Authorization' => $this->token
            ])->post($this->url . '/send', [
                'target' => $phone,
                'message' => $message,
                'countryCode' => '62', // Kode Indonesia
            ]);

            Log::info('📥 Response Fonnte:', [
                'status' => $response->status(),
                'body' => $response->json()
            ]);

            if ($response->successful()) {
                $result = $response->json();
                
                if (isset($result['status']) && $result['status'] === true) {
                    return [
                        'success' => true,
                        'message' => 'OTP berhasil dikirim',
                        'data' => $result
                    ];
                } else {
                    return [
                        'success' => false,
                        'message' => $result['reason'] ?? 'Gagal mengirim OTP'
                    ];
                }
            }

            return [
                'success' => false,
                'message' => 'Gagal mengirim OTP: ' . $response->body()
            ];

        } catch (\Exception $e) {
            Log::error('❌ Fonnte Error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Kirim pesan WhatsApp
     */
    public function sendMessage($phone, $message)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => $this->token
            ])->post($this->url . '/send', [
                'target' => $phone,
                'message' => $message,
                'countryCode' => '62',
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Fonnte Send Message Error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Build template pesan OTP
     */
    private function buildOTPMessage($otp)
    {
        return "*KASIRPRO - KODE OTP*

Halo,

Berikut adalah kode OTP Anda untuk reset password:

*{$otp}*

⏱️ Kode berlaku 15 menit.

⚠️ Jangan berikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari KasirPro.

Jika Anda tidak meminta reset password, abaikan pesan ini.

Terima kasih,
*Tim KasirPro*";
    }

    /**
     * Cek status pengiriman
     */
    public function checkStatus($id)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => $this->token
            ])->get($this->url . '/status', [
                'id' => $id
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Fonnte Check Status Error: ' . $e->getMessage());
            return null;
        }
    }
}
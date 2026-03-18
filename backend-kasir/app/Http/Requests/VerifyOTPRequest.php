<?php
// app/Http/Requests/VerifyOTPRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOTPRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email' => 'required|email|exists:admin,email',
            'otp_code' => 'required|string|size:6'
        ];
    }

    public function messages()
    {
        return [
            'email.required' => 'Email harus diisi',
            'email.exists' => 'Email tidak terdaftar',
            'otp_code.required' => 'Kode OTP harus diisi',
            'otp_code.size' => 'Kode OTP harus 6 digit'
        ];
    }
}
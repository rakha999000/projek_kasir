<?php
// app/Http/Requests/ResetPasswordRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'email' => 'required|email|exists:admin,email',
            'otp_code' => 'required|string|size:6',
            'new_password' => 'required|string|min:6|max:10',
            'confirm_password' => 'required|same:new_password'
        ];
    }

    public function messages()
    {
        return [
            'email.required' => 'Email harus diisi',
            'email.exists' => 'Email tidak terdaftar',
            'otp_code.required' => 'Kode OTP harus diisi',
            'otp_code.size' => 'Kode OTP harus 6 digit',
            'new_password.required' => 'Password baru harus diisi',
            'new_password.min' => 'Password minimal 6 karakter',
            'new_password.max' => 'Password maksimal 10 karakter',
            'confirm_password.required' => 'Konfirmasi password harus diisi',
            'confirm_password.same' => 'Konfirmasi password tidak cocok'
        ];
    }
}
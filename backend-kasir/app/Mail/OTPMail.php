<?php
// app/Mail/OTPMail.php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OTPMail extends Mailable
{
    use Queueable, SerializesModels;

    public $otpCode;
    public $username;

    public function __construct($otpCode, $username)
    {
        $this->otpCode = $otpCode;
        $this->username = $username;
    }

    public function build()
    {
        return $this->from(env('MAIL_FROM_ADDRESS', 'noreply@kasirpro.com'), 'KasirPro')
                    ->subject('Kode OTP Reset Password')
                    ->view('emails.otp');
    }
}
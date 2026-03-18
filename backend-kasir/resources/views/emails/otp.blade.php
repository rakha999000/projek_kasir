<!-- resources/views/emails/otp.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <title>Kode OTP Reset Password</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; background: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 5px; }
        .header { background: #3b82f6; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; }
        .otp-box { background: #f3f4f6; padding: 20px; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #3b82f6; border-radius: 5px; margin: 20px 0; }
        .footer { text-align: center; padding: 20px; color: #6b7280; font-size: 12px; border-top: 1px solid #ddd; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>KasirPro</h2>
        </div>
        <div class="content">
            <p>Halo <strong>{{ $username }}</strong>,</p>
            <p>Kode OTP Anda untuk reset password:</p>
            <div class="otp-box">{{ $otpCode }}</div>
            <p>Kode berlaku 15 menit.</p>
        </div>
        <div class="footer">
            <p>© {{ date('Y') }} KasirPro. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
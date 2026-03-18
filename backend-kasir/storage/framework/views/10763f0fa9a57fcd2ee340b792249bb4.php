<!-- resources/views/emails/forgot-otp.blade.php -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode OTP Reset Password - KasirPro</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: #f4f4f7;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 32px;
        }
        .header h1 span {
            color: #fbbf24;
        }
        .content {
            padding: 40px 30px;
        }
        .otp-box {
            background: #f0f9ff;
            border: 2px solid #3b82f6;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin: 30px 0;
        }
        .otp-code {
            font-size: 48px;
            font-weight: bold;
            letter-spacing: 10px;
            color: #1e40af;
            font-family: monospace;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #fbbf24;
            padding: 15px;
            margin: 20px 0;
            color: #856404;
        }
        .footer {
            background: #f8fafc;
            padding: 20px;
            text-align: center;
            color: #64748b;
            font-size: 12px;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Kasir<span>Pro</span></h1>
            <p>Reset Password - Kode Verifikasi</p>
        </div>
        
        <div class="content">
            <p>Halo <strong><?php echo e($username); ?></strong>,</p>
            <p>Kami menerima permintaan reset password untuk akun Anda dengan email:</p>
            <p style="background: #f1f5f9; padding: 10px; border-radius: 5px;"><strong><?php echo e($email); ?></strong></p>
            
            <div class="otp-box">
                <div style="font-size: 14px; color: #64748b; margin-bottom: 10px;">Kode OTP Anda:</div>
                <div class="otp-code"><?php echo e($otp); ?></div>
                <div style="margin-top: 15px; color: #059669;">⏱️ Berlaku 15 menit</div>
            </div>

            <div class="warning">
                <strong>⚠️ PERHATIAN!</strong><br>
                Jangan berikan kode OTP ini kepada siapa pun. Kami tidak akan pernah memintanya.
            </div>

            <p style="color: #475569; font-size: 14px;">
                Jika Anda tidak meminta reset password, abaikan email ini.
            </p>
        </div>

        <div class="footer">
            <p>© <?php echo e($year); ?> KasirPro. Hak Cipta Dilindungi.</p>
            <p>Email ini dikirim secara otomatis.</p>
        </div>
    </div>
</body>
</html><?php /**PATH C:\xampp\htdocs\projek_kasir\backend-kasir\resources\views/emails/forgot-otp.blade.php ENDPATH**/ ?>
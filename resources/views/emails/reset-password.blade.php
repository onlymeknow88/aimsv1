<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AIMS - Reset Password Notification</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f1f5f9; margin: 0; padding: 24px; color: #334155;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e2e8f0;">
        <!-- Header -->
        <tr>
            <td style="background-color: #153B73; padding: 20px 24px; text-align: left;">
                <table cellpadding="0" cellspacing="0" border="0" style="width: 100%;">
                    <tr>
                        <td style="width: 44px; vertical-align: middle;">
                            <img src="{{ asset('images/aims/aims-diagram-full-transparent.png') }}" width="40" height="40" alt="AIMS" style="display: block; border-radius: 8px;">
                        </td>
                        <td style="padding-left: 12px; vertical-align: middle;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 18px; font-weight: bold; letter-spacing: 0.5px;">AIMS</h1>
                            <p style="color: #94a3b8; margin: 2px 0 0 0; font-size: 12px;">DemoMining Integrated Management System</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Body -->
        <tr>
            <td style="padding: 30px;">
                <h2 style="font-size: 16px; font-weight: bold; color: #1e293b; margin-top: 0; margin-bottom: 12px;">
                    Permintaan Reset Password
                </h2>
                <p style="font-size: 13px; line-height: 1.6; color: #475569; margin-bottom: 20px;">
                    Halo <strong>{{ $user->name ?? 'Pengguna AIMS' }}</strong>,<br><br>
                    Anda menerima email ini karena kami menerima permintaan untuk mereset kata sandi (password) akun Anda di sistem <strong>AIMS</strong>.
                </p>

                <!-- Button Action -->
                <div style="text-align: center; margin: 30px 0;">
                    <a href="{{ $resetUrl }}" target="_blank" rel="noopener" style="background-color: #153B73; color: #ffffff; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-size: 14px; font-weight: bold; display: inline-block;">
                        Reset Password
                    </a>
                </div>

                <p style="font-size: 12px; line-height: 1.6; color: #64748b; margin-bottom: 12px;">
                    Tautan reset password ini hanya berlaku selama <strong>{{ $expire ?? 60 }} menit</strong>.
                </p>
                <p style="font-size: 12px; line-height: 1.6; color: #64748b; margin-bottom: 24px;">
                    Jika Anda tidak meminta reset password, tidak ada tindakan lebih lanjut yang diperlukan. Kata sandi Anda tetap aman.
                </p>

                <!-- Fallback URL -->
                <div style="border-top: 1px solid #e2e8f0; padding-top: 16px;">
                    <p style="font-size: 11px; color: #94a3b8; word-break: break-all; margin: 0; line-height: 1.5;">
                        Jika tombol di atas tidak dapat diklik, salin dan tempel tautan berikut ke browser web Anda:<br>
                        <a href="{{ $resetUrl }}" style="color: #153B73; text-decoration: underline;">{{ $resetUrl }}</a>
                    </p>
                </div>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="background-color: #f8fafc; padding: 16px 24px; text-align: center; border-top: 1px solid #e2e8f0;">
                <p style="margin: 0; font-size: 11px; color: #94a3b8;">
                    Email ini dikirimkan secara otomatis oleh sistem AIMS. Harap jangan membalas email ini.<br>
                    &copy; {{ date('Y') }} DemoMining Integrated Management System. All rights reserved.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>

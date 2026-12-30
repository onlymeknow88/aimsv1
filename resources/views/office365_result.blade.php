<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office 365 OAuth Authorization - AIMS</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/aims/favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('images/aims/favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/aims/apple-touch-icon.png') }}">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #0f172a;
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
        }
        .card {
            background-color: #1e293b;
            border: 1px solid #334155;
            border-radius: 16px;
            padding: 36px;
            max-width: 500px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 28px;
        }
        .success { background-color: rgba(34, 197, 94, 0.15); color: #22c55e; }
        .error { background-color: rgba(239, 68, 68, 0.15); color: #ef4444; }
        h1 { font-size: 20px; margin: 0 0 12px; font-weight: 800; }
        p { font-size: 14px; color: #94a3b8; margin: 0 0 24px; line-height: 1.6; word-break: break-word; }
        .meta-box {
            background-color: #0f172a;
            border: 1px solid #334155;
            border-radius: 10px;
            padding: 14px 18px;
            text-align: left;
            margin-bottom: 24px;
            font-size: 13px;
        }
        .meta-row { display: flex; justify-content: space-between; margin-bottom: 6px; }
        .meta-row:last-child { margin-bottom: 0; }
        .meta-label { color: #64748b; }
        .meta-val { color: #f8fafc; font-weight: 600; }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #1d4ed8, #153B73);
            color: #fff;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="card">
        <img src="{{ asset('images/aims/aims-diagram-full-transparent.png') }}" width="48" height="48" alt="AIMS" style="display: block; margin: 0 auto 16px; border-radius: 12px; background: #fff; padding: 3px;">
        @if($success)
            <div class="icon success">✓</div>
            <h1>Authorization Berhasil!</h1>
            <p>{{ $message }}</p>
            @if(isset($expires_at))
            <div class="meta-box">
                <div class="meta-row">
                    <span class="meta-label">Config ID:</span>
                    <span class="meta-val">{{ $config_id ?? 3 }}</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Status Token:</span>
                    <span class="meta-val" style="color: #22c55e;">Aktif (Valid)</span>
                </div>
                <div class="meta-row">
                    <span class="meta-label">Kedaluwarsa:</span>
                    <span class="meta-val">{{ $expires_at }}</span>
                </div>
            </div>
            @endif
        @else
            <div class="icon error">✕</div>
            <h1>Authorization Gagal</h1>
            <p>{{ $message }}</p>
        @endif
        <div>
            <a href="/admin/dashboard" class="btn">Kembali ke Dashboard Admin</a>
        </div>
    </div>
</body>
</html>

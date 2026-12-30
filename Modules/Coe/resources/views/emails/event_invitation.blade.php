<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ !empty($isCancelled) ? 'Pemberitahuan Pembatalan Acara' : 'Undangan Acara' }} - Calendar of Events</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f9fafb;">
    <div style="max-width: 600px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 24px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); background-color: #ffffff;">
        <div style="text-align: center; margin-bottom: 16px;">
            <img src="{{ asset('images/aims/aims-diagram-full-transparent.png') }}" width="48" height="48" alt="DemoMining Integrated Management System AIMS v1.0" style="display: inline-block; border-radius: 12px;">
        </div>
        @if(!empty($isCancelled))
            <h2 style="color: #dc2626; border-bottom: 2px solid #dc2626; padding-bottom: 8px; margin-top: 0;">Pemberitahuan Pembatalan Acara (Calendar of Events)</h2>
            <p>Halo,</p>
            <p>Kami menginformasikan bahwa acara berikut yang terdaftar di sistem DemoMining Integrated Management System AIMS v1.0 telah <strong>DIBATALKAN</strong>:</p>
        @else
            <h2 style="color: #153B73; border-bottom: 2px solid #153B73; padding-bottom: 8px; margin-top: 0;">Undangan Acara (Calendar of Events)</h2>
            <p>Halo,</p>
            <p>Anda diundang untuk menghadiri acara berikut yang terdaftar di sistem DemoMining Integrated Management System AIMS v1.0:</p>
        @endif
        <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
            <tr>
                <td style="padding: 8px 0; font-weight: bold; width: 140px; vertical-align: top;">Judul Acara:</td>
                <td style="padding: 8px 0; color: #555;">{{ $event->title }}</td>
            </tr>
            <tr>
                <td style="padding: 8px 0; font-weight: bold; vertical-align: top;">Tanggal Mulai:</td>
                <td style="padding: 8px 0; color: #555;">{{ \Carbon\Carbon::parse($event->start_date)->timezone(config('app.display_timezone'))->format('d F Y') }}</td>
            </tr>
            @if($event->end_date)
            <tr>
                <td style="padding: 8px 0; font-weight: bold; vertical-align: top;">Tanggal Selesai:</td>
                <td style="padding: 8px 0; color: #555;">{{ \Carbon\Carbon::parse($event->end_date)->timezone(config('app.display_timezone'))->format('d F Y') }}</td>
            </tr>
            @endif
            <tr>
                <td style="padding: 8px 0; font-weight: bold; vertical-align: top;">Status:</td>
                <td style="padding: 8px 0; color: #555;">
                    @php
                        $st = strtolower(trim((string)$event->status));
                        $isCanc = in_array($st, ['cancelled', 'cancel', 'canceled']);
                        $bgColor = $isCanc ? '#fee2e2' : '#eff6ff';
                        $textColor = $isCanc ? '#dc2626' : '#1d4ed8';
                    @endphp
                    <span style="background-color: {{ $bgColor }}; color: {{ $textColor }}; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 700;">
                        {{ $event->status }}
                    </span>
                </td>
            </tr>
            @if($event->description)
            <tr>
                <td style="padding: 8px 0; font-weight: bold; vertical-align: top;">Deskripsi:</td>
                <td style="padding: 8px 0; color: #555; white-space: pre-line;">{!! nl2br(e(trim(preg_replace('/\n{3,}/', "\n\n", html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/(p|div|li|tr|h[1-6])>/i', "\n", $event->description))))))) !!}</td>
            </tr>
            @endif
        </table>
        <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #9ca3af; text-align: center;">
            Pesan otomatis dari Sistem DemoMining Integrated Management System AIMS v1.0. Mohon tidak membalas email ini.
        </div>
    </div>
</body>
</html>

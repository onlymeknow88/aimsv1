<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>AIMS - PICA - Rekap Temuan PICA - Area {{ $area_name ?? 'Operasional' }}</title>
    <!--[if mso]>
    <style>
        table {border-collapse:collapse;border-spacing:0;border:none;margin:0;}
        div, td {padding:0;}
        div {margin:0 !important;}
    </style>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        body, table, td, div, p, a, span {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
        }
        a {
            text-decoration: none;
        }
        @media screen and (max-width: 600px) {
            .container {
                width: 100% !important;
                max-width: 100% !important;
                padding: 10px !important;
            }
            .content-card {
                padding: 24px 16px !important;
                border-radius: 12px !important;
            }
        }
    </style>
</head>
<body style="margin:0;padding:0;word-spacing:normal;background-color:#f4f6f8;">
    <div role="article" aria-roledescription="email" lang="id" style="text-size-adjust:100%;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;background-color:#f4f6f8;padding: 36px 0;">
        <table role="presentation" style="width:100%;border:none;border-spacing:0;">
            <tr>
                <td align="center" style="padding:0;">
                    <!--[if mso]>
                    <table role="presentation" align="center" style="width:600px;">
                    <tr>
                    <td>
                    <![endif]-->
                    <table class="container" role="presentation" style="width:100%;max-width:600px;border:none;border-spacing:0;text-align:left;font-size:14px;line-height:22px;color:#334155;">
                        <!-- Header Logo & Brand -->
                        <tr>
                            <td style="padding: 0 24px 20px 24px; text-align: center;">
                                <table role="presentation" style="width:100%; border:none; border-spacing:0;">
                                    <tr>
                                        <td align="center" style="padding-bottom: 8px;">
                                            <img src="{{ asset('images/aims/aims-diagram-full-transparent.png') }}" width="80" height="80" alt="AIMS" style="display: block; margin: 0 auto; border-radius: 16px;">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td align="center">
                                            <h2 style="margin: 0; font-size: 17px; font-weight: 700; color: #1e293b; letter-spacing: -0.01em;">
                                                DemoMining Integrated Management System AIMS v1.0
                                            </h2>
                                            <span style="font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-top: 4px;">
                                                Problem Identification & Corrective Action (PICA)
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <!-- Main Content Card -->
                        <tr>
                            <td class="content-card" style="padding:32px; background-color:#ffffff; border-radius:16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                                <p style="margin-top:0; margin-bottom:14px; font-size:15px; font-weight:700; color:#1e293b;">
                                    Halo {{ $pja_name ?? 'Bapak/Ibu PJA' }} (PJA {{ $area_name ?? 'Operasional' }}),
                                </p>

                                <p style="margin-top:0; margin-bottom:20px; color:#475569; font-size:14px; line-height:22px;">
                                    Berikut adalah rekap temuan PICA yang membutuhkan perhatian dan tindakan perbaikan dari Anda. Email ini dikirimkan secara berkala pada saat jadwal rutin (09:00, 12:00, 15:00, 17:00) hanya apabila terdapat temuan aktif di area Anda.
                                </p>

                                <h3 style="margin-top:0; margin-bottom:16px; font-size:14.5px; font-weight:700; color:#153B73;">
                                    Daftar Temuan PICA (Batch {{ $batch_time ?? date('H:i') }}):
                                </h3>

                                @if(!empty($findings) && count($findings) > 0)
                                    <div style="margin-bottom: 24px;">
                                        @foreach($findings as $index => $item)
                                            <div style="margin-bottom: 16px; padding: 14px 16px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                                                <div style="font-weight: 700; font-size: 13.5px; color: #1e293b; margin-bottom: 8px;">
                                                    {{ $index + 1 }}. #{{ $item['identity_id'] ?? '-' }} — {{ $item['source_or_type'] ?? 'Temuan PICA' }}
                                                </div>
                                                <div style="font-size: 12.5px; color: #334155; line-height: 20px; padding-left: 6px;">
                                                    <div style="margin-bottom: 4px;">
                                                        <strong style="color: #475569;">• Masalah:</strong> {{ $item['non_compliance'] ?? '-' }}
                                                    </div>
                                                    <div style="margin-bottom: 4px;">
                                                        <strong style="color: #475569;">• Tindakan Dibutuhkan:</strong> {{ $item['corrective_action'] ?? '-' }}
                                                    </div>
                                                    <div>
                                                        <strong style="color: #475569;">• Batas Waktu:</strong> 
                                                        <span style="color: #b45309; font-weight: 700;">{{ $item['due_date'] ?? '-' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div style="padding: 16px; background-color: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; text-align: center; color: #64748b; font-size: 13px; margin-bottom: 24px;">
                                        Tidak ada temuan PICA aktif yang menunggu tindak lanjut di area Anda saat ini.
                                    </div>
                                @endif

                                @if(!empty($action_url))
                                <!-- Action Button (Solid Blue Centered Button) -->
                                <table role="presentation" style="width:100%; border:none; border-spacing:0; margin-top:24px; margin-bottom:12px;">
                                    <tr>
                                        <td align="center">
                                            <a href="{{ $action_url }}" style="display: inline-block; padding: 12px 28px; background-color: #2563eb; color: #ffffff; font-size: 13.5px; font-weight: 700; text-decoration: none; border-radius: 8px; box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2); -webkit-text-size-adjust: none;">
                                                {!! $action_text ?? 'Tinjau &amp; Tindak Lanjuti di Sistem PICA' !!}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                @endif

                                <div style="text-align: center; font-size: 12px; color: #64748b; margin-top: 20px; font-weight: 500;">
                                    Sistem PICA (Problem Identification and Corrective Action) - OHS Department
                                </div>
                            </td>
                        </tr>

                        <!-- Footer -->
                        <tr>
                            <td style="padding: 24px 20px 0 20px; text-align: center; font-size: 11px; line-height: 18px; color: #94a3b8;">
                                <p style="margin: 0 0 6px 0;">
                                    Email ini dikirimkan secara otomatis oleh scheduler sistem <strong>DemoMining Integrated Management System AIMS v1.0</strong>. Mohon tidak membalas langsung ke alamat email ini.
                                </p>
                                <p style="margin: 0; color: #cbd5e1;">
                                    &copy; {{ date('Y') }} PT DemoMining Resources Indonesia Tbk. All rights reserved.
                                </p>
                            </td>
                        </tr>
                    </table>
                    <!--[if mso]>
                    </td>
                    </tr>
                    </table>
                    <![endif]-->
                </td>
            </tr>
        </table>
    </div>
</body>
</html>

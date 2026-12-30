<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>AIMS - Field Leadership - [Batch {{ $batch_time ?? date('H:i') }}] Rekap Temuan - Area {{ $area_name ?? 'Operasional' }}</title>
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
                                                Field Leadership (Rekap Temuan Berkala)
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
                                    Halo {{ $pja_name ?? 'Bapak/Ibu PJA' }} (PJA Area {{ $area_name ?? 'Operasional' }}),
                                </p>

                                <p style="margin-top:0; margin-bottom:20px; color:#475569; font-size:14px; line-height:22px;">
                                    Berikut adalah rekap temuan Field Leadership (Plan Task Observation, Take Time Talk, Hazard Report) yang dilaporkan di area Anda.
                                </p>

                                <h3 style="margin-top:0; margin-bottom:16px; font-size:14px; font-weight:700; color:#153B73;">
                                    Daftar Temuan Field Leadership (Batch {{ $batch_time ?? date('H:i') }}):
                                </h3>

                                @if(!empty($findings) && count($findings) > 0)
                                    <div style="margin-bottom: 24px;">
                                        @foreach($findings as $index => $item)
                                            <div style="margin-bottom: 16px; padding: 14px 16px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                                                <div style="font-weight: 700; font-size: 13px; color: #1e293b; margin-bottom: 6px;">
                                                    {{ $index + 1 }}. #{{ $item['fl_number'] ?? '-' }} — {{ $item['type'] ?? 'Observasi' }}
                                                </div>
                                                <div style="font-size: 12px; color: #475569; line-height: 20px; padding-left: 8px;">
                                                    <div style="margin-bottom: 2px;">
                                                        <strong style="color: #64748b;">• Kategori:</strong> {{ $item['category'] ?? '-' }}
                                                    </div>
                                                    <div style="margin-bottom: 2px;">
                                                        <strong style="color: #64748b;">• Temuan:</strong> {{ $item['condition'] ?? '-' }}
                                                    </div>
                                                    <div>
                                                        <strong style="color: #64748b;">• Batas Waktu:</strong> 
                                                        <span style="color: #b45309; font-weight: 600;">{{ $item['due_date'] ?? '-' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div style="padding: 16px; background-color: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; text-align: center; color: #64748b; font-size: 13px; margin-bottom: 24px;">
                                        Tidak ada temuan baru dalam batch ini.
                                    </div>
                                @endif

                                @if(!empty($action_url))
                                <!-- Action Link Href (Sesuai Standar DocumentSystem & PICA) -->
                                <table role="presentation" style="width:100%; border:none; border-spacing:0; margin-top:20px; margin-bottom:4px;">
                                    <tr>
                                        <td align="center" style="padding-top:4px;">
                                            <a href="{{ $action_url }}" style="color: #2563eb; font-size: 14px; font-weight: 600; text-decoration: underline; -webkit-text-size-adjust: none;">
                                                {{ $action_text ?? 'Buka Dokumen di AIMS' }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                @endif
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

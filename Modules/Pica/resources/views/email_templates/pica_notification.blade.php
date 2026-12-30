<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $subject ?? ($header_title ?? 'Notifikasi PICA - AIMS') }}</title>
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
                                                PICA (Problem Identification &amp; Corrective Action)
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <!-- Main Content Card -->
                        <tr>
                            <td class="content-card" style="padding:32px; background-color:#ffffff; border-radius:16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                                <h1 style="margin-top:0; margin-bottom:10px; font-size:20px; line-height:28px; font-weight:700; color:#1e293b; letter-spacing:-0.02em;">
                                    {{ $header_title ?? 'Pemberitahuan Dokumen PICA' }}
                                </h1>

                                <p style="margin-top:0; margin-bottom:20px; color:#475569; font-size:14px; line-height:22px;">
                                    {{ $description_text ?? 'Berikut adalah rincian informasi dan status terkini dari dokumen PICA:' }}
                                </p>

                                <!-- Details Table -->
                                <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 22px; overflow: hidden;">
                                    @if(!empty($identity_id))
                                    <tr>
                                        <td width="35%" style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Identity ID</td>
                                        <td style="padding: 10px 14px; font-size: 13px; font-weight: 700; color: #153B73; border-bottom: 1px solid #e2e8f0;">{{ $identity_id }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($source))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Sumber (Source)</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">{{ $source }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($company))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Perusahaan</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">{{ $company }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($location))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Lokasi / Area</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">{{ $location }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($non_compliance))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Temuan (Non-Compliance)</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0; line-height: 1.5;">{{ $non_compliance }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($root_cause))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Akar Masalah (Root Cause)</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0; line-height: 1.5;">{{ $root_cause }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($corrective_action))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Tindakan Perbaikan</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0; line-height: 1.5;">{{ $corrective_action }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($target_date))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Target Selesai</td>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 600; color: #b45309; border-bottom: 1px solid #e2e8f0;">{{ $target_date }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($settlement_date))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Tanggal Selesai Aktual</td>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 600; color: #15803d; border-bottom: 1px solid #e2e8f0;">{{ $settlement_date }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($pja_name))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Penanggung Jawab Area (PJA)</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">{{ $pja_name }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($creator))
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b; border-bottom: 1px solid #e2e8f0;">Pelapor / Pembuat</td>
                                        <td style="padding: 10px 14px; font-size: 12px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">{{ $creator }}</td>
                                    </tr>
                                    @endif

                                    @if(!empty($status))
                                    @php
                                        $badgeBg = '#f1f5f9';
                                        $badgeColor = '#475569';
                                        if (in_array($status, ['On Review PJA', 'Draft'])) {
                                            $badgeBg = '#fef3c7';
                                            $badgeColor = '#92400e';
                                        } elseif ($status === 'On Review CRS') {
                                            $badgeBg = '#dbeafe';
                                            $badgeColor = '#1e40af';
                                        } elseif ($status === 'Open') {
                                            $badgeBg = '#ccfbf1';
                                            $badgeColor = '#115e59';
                                        } elseif ($status === 'Overdue') {
                                            $badgeBg = '#fee2e2';
                                            $badgeColor = '#991b1b';
                                        } elseif ($status === 'Closed') {
                                            $badgeBg = '#dcfce7';
                                            $badgeColor = '#166534';
                                        }
                                    @endphp
                                    <tr>
                                        <td style="padding: 10px 14px; font-size: 12px; font-weight: 700; color: #64748b;">Status Dokumen</td>
                                        <td style="padding: 10px 14px; font-size: 12px;">
                                            <span style="display: inline-block; padding: 4px 10px; font-size: 11px; font-weight: 700; border-radius: 9999px; background-color: {{ $badgeBg }}; color: {{ $badgeColor }};">
                                                {{ $status }}
                                            </span>
                                        </td>
                                    </tr>
                                    @endif
                                </table>

                                <!-- ALUR PERSETUJUAN (APPROVAL TIMELINE) - Sesuai Standar DocumentSystem -->
                                <h3 style="font-size: 13px; font-weight: 700; color: #1e293b; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 24px; margin-bottom: 12px;">
                                    Alur Persetujuan (Approval Timeline)
                                </h3>

                                <table style="width:100%; border-collapse:collapse; margin-bottom:22px; border: 1px solid #edf2f7; font-size: 12px; border-radius: 8px; overflow: hidden;">
                                    <thead>
                                        <tr style="background-color: #153B73; color: #ffffff;">
                                            <th style="padding: 10px 14px; text-align: left; font-weight: 600;">Tahap Approval</th>
                                            <th style="padding: 10px 14px; text-align: left; font-weight: 600;">Nama Pemeriksa</th>
                                            <th style="padding: 10px 14px; text-align: center; font-weight: 600;">Status</th>
                                            <th style="padding: 10px 14px; text-align: center; font-weight: 600;">Tanggal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Tahap 1: Pembuat Dokumen (Maker) -->
                                        @php
                                            $docObj = $document ?? null;
                                            $makerDate = !empty($docObj?->created_at)
                                                ? \Carbon\Carbon::parse($docObj->created_at)->format('d M Y, H:i')
                                                : ($date ?? '-');
                                        @endphp
                                        <tr style="border-bottom: 1px solid #edf2f7; background-color: #ffffff;">
                                            <td style="padding: 10px 14px; color: #334155; font-weight: 500;">Pembuat Dokumen (Maker)</td>
                                            <td style="padding: 10px 14px; color: #475569;">{{ $creator ?? '-' }}</td>
                                            <td style="padding: 10px 14px; text-align: center;">
                                                <span style="font-size: 10px; font-weight: 700; background-color: #dcfce7; color: #16a34a; padding: 2px 6px; border-radius: 4px;">
                                                    Diajukan
                                                </span>
                                            </td>
                                            <td style="padding: 10px 14px; text-align: center; color: #64748b;">
                                                {{ $makerDate }}
                                            </td>
                                        </tr>

                                        <!-- Tahap 2: Review PJA -->
                                        @php
                                            $pjaStatus = 'Belum Mulai';
                                            $pjaColor = ['bg' => '#f1f5f9', 'text' => '#475569'];
                                            $pjaDate = '-';

                                            $isPjaReject = ($docObj?->rejected_by_stage === 'pja');

                                            if (($status ?? '') === 'Draft') {
                                                $pjaStatus = 'Belum Mulai';
                                            } elseif (($status ?? '') === 'On Review PJA') {
                                                $pjaStatus = 'Menunggu';
                                                $pjaColor = ['bg' => '#fef3c7', 'text' => '#d97706'];
                                            } elseif ($isPjaReject) {
                                                $pjaStatus = 'Dikembalikan';
                                                $pjaColor = ['bg' => '#fee2e2', 'text' => '#dc2626'];
                                                $pjaDate = !empty($docObj?->updated_at) ? \Carbon\Carbon::parse($docObj->updated_at)->format('d M Y, H:i') : '-';
                                            } elseif (in_array(($status ?? ''), ['On Review CRS', 'Open', 'Overdue', 'Closed'])) {
                                                $pjaStatus = 'Disetujui';
                                                $pjaColor = ['bg' => '#dcfce7', 'text' => '#16a34a'];
                                                $pjaDate = !empty($docObj?->updated_at) ? \Carbon\Carbon::parse($docObj->updated_at)->format('d M Y, H:i') : '-';
                                            }
                                        @endphp
                                        <tr style="border-bottom: 1px solid #edf2f7; background-color: #f8fafc;">
                                            <td style="padding: 10px 14px; color: #334155; font-weight: 500;">Review PJA (Tahap 1)</td>
                                            <td style="padding: 10px 14px; color: #475569;">{{ $pja_name ?? 'Penanggung Jawab Area' }}</td>
                                            <td style="padding: 10px 14px; text-align: center;">
                                                <span style="font-size: 10px; font-weight: 700; background-color: {{ $pjaColor['bg'] }}; color: {{ $pjaColor['text'] }}; padding: 2px 6px; border-radius: 4px;">
                                                    {{ $pjaStatus }}
                                                </span>
                                            </td>
                                            <td style="padding: 10px 14px; text-align: center; color: #64748b;">
                                                {{ $pjaDate }}
                                            </td>
                                        </tr>

                                        <!-- Tahap 3: Verifikasi CRS -->
                                        @php
                                            $crsStatus = 'Belum Mulai';
                                            $crsColor = ['bg' => '#f1f5f9', 'text' => '#475569'];
                                            $crsDate = '-';

                                            $isCrsReject = ($docObj?->rejected_by_stage === 'crs');

                                            if (in_array(($status ?? ''), ['Draft', 'On Review PJA'])) {
                                                $crsStatus = 'Belum Mulai';
                                            } elseif (($status ?? '') === 'On Review CRS') {
                                                $crsStatus = 'Menunggu';
                                                $crsColor = ['bg' => '#dbeafe', 'text' => '#2563eb'];
                                            } elseif ($isCrsReject) {
                                                $crsStatus = 'Dikembalikan';
                                                $crsColor = ['bg' => '#fee2e2', 'text' => '#dc2626'];
                                                $crsDate = !empty($docObj?->updated_at) ? \Carbon\Carbon::parse($docObj->updated_at)->format('d M Y, H:i') : '-';
                                            } elseif (in_array(($status ?? ''), ['Open', 'Overdue', 'Closed'])) {
                                                $crsStatus = 'Terverifikasi';
                                                $crsColor = ['bg' => '#dcfce7', 'text' => '#16a34a'];
                                                $crsDate = !empty($docObj?->updated_at) ? \Carbon\Carbon::parse($docObj->updated_at)->format('d M Y, H:i') : '-';
                                            }
                                        @endphp
                                        <tr style="border-bottom: 1px solid #edf2f7; background-color: #ffffff;">
                                            <td style="padding: 10px 14px; color: #334155; font-weight: 500;">Verifikasi CRS (Tahap 2)</td>
                                            <td style="padding: 10px 14px; color: #475569;">Tim CRS / OHS Reviewer</td>
                                            <td style="padding: 10px 14px; text-align: center;">
                                                <span style="font-size: 10px; font-weight: 700; background-color: {{ $crsColor['bg'] }}; color: {{ $crsColor['text'] }}; padding: 2px 6px; border-radius: 4px;">
                                                    {{ $crsStatus }}
                                                </span>
                                            </td>
                                            <td style="padding: 10px 14px; text-align: center; color: #64748b;">
                                                {{ $crsDate }}
                                            </td>
                                        </tr>

                                        <!-- Tahap 4: Penutupan (Closed) -->
                                        @php
                                            $closeStatus = 'Belum Mulai';
                                            $closeColor = ['bg' => '#f1f5f9', 'text' => '#475569'];
                                            $closeDate = '-';

                                            if (($status ?? '') === 'Closed') {
                                                $closeStatus = 'Selesai';
                                                $closeColor = ['bg' => '#dcfce7', 'text' => '#16a34a'];
                                                $closeDate = !empty($settlement_date) ? $settlement_date : (!empty($docObj?->settlement_date) ? \Carbon\Carbon::parse($docObj->settlement_date)->format('d M Y') : '-');
                                            } elseif (in_array(($status ?? ''), ['Open', 'Overdue'])) {
                                                $closeStatus = (($status ?? '') === 'Overdue') ? 'Lewat Tempo' : 'Proses Perbaikan';
                                                $closeColor = (($status ?? '') === 'Overdue') ? ['bg' => '#fee2e2', 'text' => '#dc2626'] : ['bg' => '#ccfbf1', 'text' => '#115e59'];
                                            }
                                        @endphp
                                        <tr style="background-color: #f8fafc;">
                                            <td style="padding: 10px 14px; color: #334155; font-weight: 500;">Penyelesaian / Penutupan</td>
                                            <td style="padding: 10px 14px; color: #475569;">PJA &amp; Tim CRS</td>
                                            <td style="padding: 10px 14px; text-align: center;">
                                                <span style="font-size: 10px; font-weight: 700; background-color: {{ $closeColor['bg'] }}; color: {{ $closeColor['text'] }}; padding: 2px 6px; border-radius: 4px;">
                                                    {{ $closeStatus }}
                                                </span>
                                            </td>
                                            <td style="padding: 10px 14px; text-align: center; color: #64748b;">
                                                {{ $closeDate }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>

                                @if(!empty($notes))
                                <!-- Alert Box for Notes / Rejection Reason -->
                                <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #f59e0b; border-radius: 6px; margin-bottom: 22px;">
                                    <tr>
                                        <td style="padding: 12px 14px;">
                                            <strong style="display: block; font-size: 12px; color: #92400e; margin-bottom: 4px;">Catatan / Alasan:</strong>
                                            <span style="font-size: 13px; color: #78350f; line-height: 1.5;">{{ $notes }}</span>
                                        </td>
                                    </tr>
                                </table>
                                @endif

                                @if(!empty($action_url) && ($show_buttons ?? true))
                                <!-- Action Link Href -->
                                <table role="presentation" style="width:100%; border:none; border-spacing:0; margin-top:20px; margin-bottom:4px;">
                                    <tr>
                                        <td align="center" style="padding-top:4px;">
                                            <a href="{{ $action_url }}" style="color: #2563eb; font-size: 14px; font-weight: 600; text-decoration: underline; -webkit-text-size-adjust: none;">
                                                {{ $action_text ?? 'Buka Dokumen PICA' }}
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
                                    Email ini dikirimkan secara otomatis oleh sistem <strong>DemoMining Integrated Management System AIMS v1.0</strong>. Mohon tidak membalas langsung ke alamat email ini.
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

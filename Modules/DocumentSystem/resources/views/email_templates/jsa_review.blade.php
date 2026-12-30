<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $title ?? 'Job Safety Analysis' }}</title>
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
    <div role="article" aria-roledescription="email" lang="id" style="text-size-adjust:100%;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;background-color:#f4f6f8;padding: 40px 0;">
        <table role="presentation" style="width:100%;border:none;border-spacing:0;">
            <tr>
                <td align="center" style="padding:0;">
                    <!--[if mso]>
                    <table role="presentation" align="center" style="width:600px;">
                    <tr>
                    <td>
                    <![endif]-->
                    
                    <table class="container" role="presentation" style="width:100%;max-width:600px;border:none;border-spacing:0;text-align:left;font-size:15px;line-height:24px;color:#334155;">
                        
                        <!-- Header Logo & Brand -->
                        <tr>
                            <td style="padding: 0 24px 24px 24px; text-align: center;">
                                <table role="presentation" style="width:100%; border:none; border-spacing:0;">
                                    <tr>
                                        <td align="center" style="padding-bottom: 8px;">
                                            <img src="{{ asset('images/aims/aims-diagram-full-transparent.png') }}" width="96" height="96" alt="DemoMining Integrated Management System AIMS v1.0" style="display: block; margin: 0 auto; border-radius: 20px;">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td align="center">
                                            <h2 style="margin: 0; font-size: 18px; font-weight: 700; color: #1e293b; letter-spacing: -0.01em;">
                                                DemoMining Integrated Management System AIMS v1.0
                                            </h2>
                                            <span style="font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-top: 4px;">
                                                Job Safety Analysis (JSA)
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <!-- Main Content Card -->
                        <tr>
                            <td class="content-card" style="padding:40px; background-color:#ffffff; border-radius:16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                                <h1 style="margin-top:0; margin-bottom:12px; font-size:22px; line-height:30px; font-weight:700; color:#1e293b; letter-spacing:-0.02em;">
                                    {{ $header_title ?? 'Dokumen JSA Submitted for Review' }}
                                </h1>
                                
                                <p style="margin-top:0; margin-bottom:24px; color:#475569; font-size:15px; line-height:24px;">
                                    {{ $description_text ?? 'Berikut adalah detail informasi dokumen Job Safety Analysis (JSA) yang diajukan untuk proses review dan persetujuan:' }}
                                </p>

                                @if(!empty($reason) || !empty($comment) || !empty($notes))
                                    @php
                                        $catatanText = $reason ?? $comment ?? $notes;
                                    @endphp
                                    <div style="background-color:#fff7ed; border-left:4px solid #f97316; border-radius:6px; padding:12px 16px; margin-bottom:24px;">
                                        <strong style="color:#c2410c; font-size:13px; display:block; margin-bottom:4px;">Catatan:</strong>
                                        <span style="color:#9a3412; font-size:13.5px; line-height:20px;">{{ $catatanText }}</span>
                                    </div>
                                @endif

                                @if(!empty($document))
                                    @php
                                        $statusMap = [
                                            '1' => ['name' => 'Draft', 'bg' => '#f1f5f9', 'text' => '#475569'],
                                            '2' => ['name' => 'Menunggu Review', 'bg' => '#fef3c7', 'text' => '#d97706'],
                                            '3' => ['name' => 'Revisi', 'bg' => '#fee2e2', 'text' => '#dc2626'],
                                            '5' => ['name' => 'Aktif', 'bg' => '#dcfce7', 'text' => '#16a34a'],
                                        ];
                                        $currStatus = (string) $document->status;
                                        $statusInfo = $statusMap[$currStatus] ?? ['name' => 'Menunggu Review', 'bg' => '#fef3c7', 'text' => '#d97706'];

                                        $bpHead = $document->businessProcess?->head?->name
                                            ?? $document->businessProcess?->head?->user?->name
                                            ?? $document->businessProcess?->user?->name
                                            ?? '-';
                                    @endphp

                                    <!-- DETAIL JSA Section Header -->
                                    <h3 style="font-size: 13px; font-weight: 700; color: #1e293b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px;">
                                        Detail Dokumen JSA
                                    </h3>

                                    <!-- Detail Table -->
                                    <table role="presentation" style="width:100%; border:none; border-spacing:0; background-color:#f8fafc; border-radius:12px; margin-bottom:28px; border: 1px solid #edf2f7; font-size: 14px;">
                                        <tr>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; width: 35%; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                No. Dokumen
                                            </td>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-weight: 700; color: #153b73;">
                                                {{ $document->document_number ?? 'DRAFT' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Judul JSA
                                            </td>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-weight: 600; color: #1e293b;">
                                                {{ $document->title }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Perusahaan
                                            </td>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; color: #334155;">
                                                {{ $document->company?->company_name ?? '-' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Bisnis Proses
                                            </td>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; color: #334155;">
                                                {{ $document->businessProcess?->name ?? '-' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Departemen
                                            </td>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; color: #334155;">
                                                {{ $document->department?->name ?? '-' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Detail Lokasi
                                            </td>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; color: #334155;">
                                                {{ $document->detail_location ?? '-' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Masa Berlaku
                                            </td>
                                            <td style="padding: 14px 18px; border-bottom: 1px solid #edf2f7; color: #334155;">
                                                @php
                                                    $createdDate = $document->doc_created ? \Carbon\Carbon::parse($document->doc_created) : ($document->created_at ? \Carbon\Carbon::parse($document->created_at) : null);
                                                    $expiredDate = $createdDate ? $createdDate->copy()->addDays(30) : null;
                                                @endphp
                                                {{ $expiredDate ? $expiredDate->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y') . ' (30 Hari)' : '30 Hari' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 14px 18px; font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Status Dokumen
                                            </td>
                                            <td style="padding: 14px 18px;">
                                                <span style="font-size: 11px; font-weight: 700; background-color: {{ $statusInfo['bg'] }}; color: {{ $statusInfo['text'] }}; padding: 3px 10px; border-radius: 12px; border: 1px solid {{ $statusInfo['text'] }}33;">
                                                    {{ $statusInfo['name'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    </table>

                                    <!-- ALUR PERSETUJUAN (APPROVAL TIMELINE) Section Header -->
                                    <h3 style="font-size: 13px; font-weight: 700; color: #1e293b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px;">
                                        Alur Persetujuan (Approval Timeline)
                                    </h3>

                                    <!-- Approval Timeline Table -->
                                    <table style="width:100%; border-collapse:collapse; margin-bottom:28px; border: 1px solid #edf2f7; font-size: 13px; border-radius: 8px; overflow: hidden;">
                                        <thead>
                                            <tr style="background-color: #153b73; color: #ffffff;">
                                                <th style="padding: 10px 14px; text-align: left; font-weight: 600;">Tahapan</th>
                                                <th style="padding: 10px 14px; text-align: left; font-weight: 600;">Pemeriksa / Peserta</th>
                                                <th style="padding: 10px 14px; text-align: center; font-weight: 600;">Status</th>
                                                <th style="padding: 10px 14px; text-align: center; font-weight: 600;">Tanggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Row 1: Pembuat JSA -->
                                            <tr style="border-bottom: 1px solid #edf2f7; background-color: #ffffff;">
                                                <td style="padding: 10px 14px; color: #334155; font-weight: 500;">Pembuat JSA (Maker)</td>
                                                <td style="padding: 10px 14px; color: #475569;">{{ $document->creator?->name ?? $document->user?->name ?? '-' }}</td>
                                                <td style="padding: 10px 14px; text-align: center;">
                                                    <span style="font-size: 10px; font-weight: 700; background-color: #dcfce7; color: #16a34a; padding: 2px 6px; border-radius: 4px;">Selesai</span>
                                                </td>
                                                <td style="padding: 10px 14px; text-align: center; color: #64748b;">
                                                    {{ $document->created_at ? $document->created_at->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y, H.i') : '-' }}
                                                </td>
                                            </tr>

                                            <!-- Row 2: OHS Operation -->
                                            @php
                                                $ohsStageStatus = 'Belum Mulai';
                                                $ohsStageColor  = ['bg' => '#f1f5f9', 'text' => '#475569'];
                                                $ohsStageDate   = '-';
                                                $ohsActor       = 'OHS Operation';

                                                $approvalAct = $document->activities ? $document->activities->first(fn($a) => $a->status_document === 'Document Approved') : null;
                                                $rejectAct   = $document->activities ? $document->activities->first(fn($a) => $a->status_document === 'Document Rejected') : null;

                                                if ($currStatus === '2') {
                                                    $ohsStageStatus = 'Menunggu';
                                                    $ohsStageColor  = ['bg' => '#fef3c7', 'text' => '#d97706'];
                                                } elseif ($currStatus === '5') {
                                                    $ohsStageStatus = 'Disetujui';
                                                    $ohsStageColor  = ['bg' => '#dcfce7', 'text' => '#16a34a'];
                                                    $ohsStageDate   = $approvalAct?->created_at
                                                        ? $approvalAct->created_at->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y, H.i')
                                                        : ($document->updated_at ? $document->updated_at->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y, H.i') : '-');
                                                    if ($approvalAct?->user?->name) {
                                                        $ohsActor = $approvalAct->user->name;
                                                    }
                                                } elseif ($currStatus === '3') {
                                                    $ohsStageStatus = 'Revisi';
                                                    $ohsStageColor  = ['bg' => '#fee2e2', 'text' => '#dc2626'];
                                                    $ohsStageDate   = $rejectAct?->created_at
                                                        ? $rejectAct->created_at->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y, H.i')
                                                        : ($document->updated_at ? $document->updated_at->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y, H.i') : '-');
                                                    if ($rejectAct?->user?->name) {
                                                        $ohsActor = $rejectAct->user->name;
                                                    }
                                                }
                                            @endphp
                                            <tr style="background-color: #f8fafc;">
                                                <td style="padding: 10px 14px; color: #334155; font-weight: 500;">OHS Operation</td>
                                                <td style="padding: 10px 14px; color: #475569;">{{ $ohsActor }}</td>
                                                <td style="padding: 10px 14px; text-align: center;">
                                                    <span style="font-size: 10px; font-weight: 700; background-color: {{ $ohsStageColor['bg'] }}; color: {{ $ohsStageColor['text'] }}; padding: 2px 6px; border-radius: 4px;">
                                                        {{ $ohsStageStatus }}
                                                    </span>
                                                </td>
                                                <td style="padding: 10px 14px; text-align: center; color: #64748b;">
                                                    {{ $ohsStageDate }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                @else
                                    <!-- Fallback Simple Table -->
                                    <table role="presentation" style="width:100%; border:none; border-spacing:0; background-color:#f8fafc; border-radius:12px; margin-bottom:28px; border: 1px solid #edf2f7;">
                                        <tr>
                                            <td style="padding: 16px 20px; border-bottom: 1px solid #edf2f7; width: 30%; font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Judul JSA
                                            </td>
                                            <td style="padding: 16px 20px; border-bottom: 1px solid #edf2f7; font-size: 15px; font-weight: 600; color: #1e293b;">
                                                {{ $title }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 16px 20px; font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em;">
                                                Pembuat / PIC
                                            </td>
                                            <td style="padding: 16px 20px; font-size: 15px; color: #334155; font-weight: 500;">
                                                {{ $pic }}
                                            </td>
                                        </tr>
                                    </table>
                                @endif

                                <!-- CTA Link -->
                                @if(!empty($action_url))
                                <table role="presentation" style="width:100%; border:none; border-spacing:0;">
                                    <tr>
                                        <td align="center" style="padding-top:4px;">
                                            <a href="{{ $action_url }}" style="color: #2563eb; font-size: 14px; font-weight: 600; text-decoration: underline; -webkit-text-size-adjust: none;">
                                                Buka Dokumen JSA
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                                @endif
                            </td>
                        </tr>

                        <!-- Footer -->
                        <tr>
                            <td style="padding: 32px 24px 0 24px; text-align: center;">
                                <p style="margin: 0; font-size: 12px; line-height: 20px; color: #94a3b8; font-weight: 500;">
                                    Email ini dikirim secara otomatis oleh sistem, mohon untuk tidak membalas email ini.
                                </p>
                                <p style="margin: 8px 0 0 0; font-size: 12px; line-height: 20px; color: #94a3b8; font-weight: 600;">
                                    © {{ date('Y') }} <a style="color: #64748b; text-decoration: underline;" href="{{ url('/') }}">DemoMining Integrated Management System AIMS v1.0</a>. All rights reserved.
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

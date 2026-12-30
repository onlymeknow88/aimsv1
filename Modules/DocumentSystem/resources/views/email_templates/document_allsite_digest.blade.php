<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>Pemberitahuan Pembaruan Dokumen (All Site)</title>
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
            .doc-table {
                font-size: 11px !important;
            }
        }
    </style>
</head>

<body style="margin:0;padding:0;word-spacing:normal;background-color:#f4f6f8;">
    <div role="article" aria-roledescription="email" lang="id" style="text-size-adjust:100%;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;background-color:#f4f6f8;padding: 30px 0;">
        <table role="presentation" style="width:100%;border:none;border-spacing:0;">
            <tr>
                <td style="padding:0;">
                    <table class="container" role="presentation" style="width:100%;border:none;border-spacing:0;text-align:left;font-size:14px;line-height:22px;color:#334155;">

                        <!-- Header Logo & Brand -->
                        <tr>
                            <td style="padding: 0 24px 20px 24px; text-align: center;">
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
                                            <span style="font-size: 11px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-top: 4px;">
                                                Document System &bull; All Site Digest
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <!-- Main Content Card -->
                        <tr>
                            <td class="content-card" style="padding:32px;">
                                @php
                                    $documents = collect($newDocuments ?? [])->concat($updatedDocuments ?? [])->unique('id')->values();
                                @endphp

                                <p style="margin:0 0 12px 0; color:#1e293b; font-size:13.5px;">Dear All,</p>
                                <p style="margin:0 0 16px 0; color:#1e293b; font-size:13.5px;">Semangat Pagi,</p>

                                <p style="margin:0 0 20px 0; color:#475569; font-size:13.5px; line-height:22px;">
                                    Berikut kami menginformasikan bahwa telah dilakukan pembaharuan dokumen dan terdapat dokumen baru yang telah berlaku dan sah sebagai berikut:
                                </p>

                                <table class="doc-table" role="presentation" style="width:100%; border-collapse:collapse; margin-bottom:24px; font-size:12px;">
                                    <thead>
                                        <tr style="background-color:#153b73; color:#ffffff; text-align:left;">
                                            <th style="padding:10px 8px; font-weight:700; text-align:center;">No</th>
                                            <th style="padding:10px 8px; font-weight:700;">Perusahaan</th>
                                            <th style="padding:10px 8px; font-weight:700;">No. Dokumen</th>
                                            <th style="padding:10px 8px; font-weight:700;">Judul Dokumen</th>
                                            <th style="padding:10px 8px; font-weight:700; text-align:center;">No. Revisi Dokumen</th>
                                            <th style="padding:10px 8px; font-weight:700; text-align:center;">Tanggal Berlaku Dokumen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($documents as $index => $doc)
                                            <tr style="border-bottom:1px solid #e2e8f0; background-color:{{ $index % 2 === 0 ? '#ffffff' : '#f8fafc' }};">
                                                <td style="padding:9px 8px; text-align:center; color:#475569;">{{ $index + 1 }}</td>
                                                <td style="padding:9px 8px; color:#334155;">{{ $doc->company->company_name ?? '-' }}</td>
                                                <td style="padding:9px 8px; font-weight:700; color:#153b73;">
                                                    <a href="{{ url('/document-system/active/detail/' . $doc->id) }}" style="color:#153b73; text-decoration:underline;">
                                                        {{ $doc->document_number ?? '-' }}
                                                    </a>
                                                </td>
                                                <td style="padding:9px 8px; color:#1e293b;">{{ $doc->title }}</td>
                                                <td style="padding:9px 8px; text-align:center; color:#475569;">{{ number_format((float) ($doc->revision ?? 0), 1) }}</td>
                                                <td style="padding:9px 8px; text-align:center; color:#475569;">
                                                    {{ $doc->doc_created ? \Carbon\Carbon::parse($doc->doc_created)->format('d-m-Y') : '-' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" style="padding:14px; text-align:center; color:#64748b; font-size:12px;">
                                                    Tidak ada dokumen baru maupun pembaruan dalam periode broadcast ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <p style="margin:0 0 8px 0; color:#475569; font-size:13px; line-height:21px;">
                                    Dokumen dapat diakses melalui link AIMS Website :
                                    <a href="{{ url('/document-system/active') }}" style="color:#2563eb; font-weight:600; text-decoration:underline;">{{ url('/document-system/active') }}</a>
                                </p>
                                <p style="margin:0 0 20px 0; color:#475569; font-size:13px; line-height:21px;">
                                    Bagi yang belum dapat mengakses WEB AIMS silahkan dapat menghubungi Tim CRS-OHS @Group Distribution AMC CRS Team atau Tim IT.
                                </p>

                                <div style="background-color:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px 14px; margin-bottom:20px; color:#92400e; font-size:12.5px; line-height:20px;">
                                    Mohon dipastikan bahwa dokumen yang berada di area Bapak/Ibu adalah dokumen yang terupdate dan berlaku terkini yang ada di WEB AIMS (dengan Watermark Uncontrolled Document).
                                </div>

                                <p style="margin:0 0 4px 0; color:#475569; font-size:13px; line-height:21px;">
                                    Jika ada pertanyaan lebih lanjut, silahkan hubungi Guntur Pasaribu atau Aprilya Noreza Haloho.
                                </p>

                                <p style="margin:20px 0 0 0; color:#64748b; font-size:12px;">
                                    Terima kasih.
                                </p>
                            </td>
                        </tr>

                        <!-- Footer -->
                        <tr>
                            <td style="padding: 24px; text-align: center; font-size: 11px; color: #94a3b8; line-height: 18px;">
                                <p style="margin: 0 0 8px 0;">
                                    Email ini dikirimkan otomatis oleh sistem DemoMining Integrated Management System AIMS v1.0 untuk grup All Site User setiap Selasa dan Jumat.
                                </p>
                                <p style="margin: 0;">
                                    &copy; {{ date('Y') }} DemoMining Integrated Management System AIMS v1.0. Seluruh hak cipta dilindungi.
                                </p>
                            </td>
                        </tr>

                    </table>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>

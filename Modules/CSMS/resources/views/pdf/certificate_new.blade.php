<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $data['doc_title'] ?? 'Sertifikat Pemenuhan CMS' }}</title>
    <style>
        @page {
            size: A4;
            margin: 32mm 10mm 14mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            color: #000;
            background: #fff;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }

        .header-fixed {
            position: fixed;
            top: -28mm;
            left: 0;
            right: 0;
            height: 26mm;
        }

        .footer-fixed {
            position: fixed;
            bottom: -11mm;
            left: 0;
            right: 0;
            height: 9mm;
            text-align: center;
            font-size: 7.5pt;
            color: #333;
            border-top: 1px solid #777;
            padding-top: 2px;
        }

        .page-break {
            page-break-before: always;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .meta-label {
            display: inline-block;
            width: 130px;
        }

        .table-bordered th, .table-bordered td {
            border: 1px solid #000;
            padding: 2.5px 4px;
        }

        .table-bordered th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>

<body>

    {{-- ── FIXED HEADER (Muncul di setiap halaman) ──────────────────────── --}}
    <div class="header-fixed">
        <table style="width: 100%; height: 100%; border-collapse: collapse; border: 1px solid #000;">
            <tr>
                <td style="width: 20%; border: 1px solid #000; padding: 4px; text-align: center; vertical-align: middle;">
                    @if(file_exists(public_path('images/DemoMining Geo Logo - Full Color.png')))
                        <img src="{{ public_path('images/DemoMining Geo Logo - Full Color.png') }}"
                            style="max-width: 100%; max-height: 20mm;" alt="DemoMining Geo Logo" />
                    @else
                        <strong style="font-size: 10pt;">DEMOMINING GEO</strong>
                    @endif
                </td>
                <td style="width: 52%; border: 1px solid #000; padding: 4px; text-align: center; vertical-align: middle; font-size: 13.5pt; font-weight: bold; letter-spacing: 0.5px;">
                    {{ $data['doc_title'] ?? 'SERTIFIKAT PEMENUHAN CMS' }}
                </td>
                <td style="width: 28%; border: 1px solid #000; padding: 4px 6px; font-size: 8pt; vertical-align: middle;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 1px 0; width: 48%;">No. Dokumen</td>
                            <td style="padding: 1px 0;">: {{ $data['doc_template_number'] ?? 'F-MAC-IMS-08-006' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0;">No. revisi</td>
                            <td style="padding: 1px 0;">: {{ $data['document_revision'] ?? '4.0' }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0;">Tanggal</td>
                            <td style="padding: 1px 0;">: {{ $data['document_template_date'] ?? '01-06-2025' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    {{-- ── FIXED FOOTER (Muncul di setiap halaman) ──────────────────────── --}}
    <div class="footer-fixed">
        Dokumen ini sah, diterbitkan secara elektronik oleh CRS Section &ndash; OHS Dept {{ $data['issuing_company'] ?? 'PT. DemoSite Coal' }}
    </div>

    {{-- ── HALAMAN 1 ────────────────────────────────────────────────────── --}}
    <div class="page-content">

        {{-- Judul Perusahaan Penerbit & Nomor --}}
        <h1 style="text-align: center; font-weight: bold; font-size: 11pt; margin: 0 0 6px 0; letter-spacing: 0.5px;">
            {{ strtoupper($data['issuing_company'] ?? 'PT. DEMOSITE COAL') }}
        </h1>

        <div style="margin: 1.5px 0;"><span class="meta-label">Nomor</span>: {{ $data['document_number'] ?? '-' }}</div>
        <div style="margin: 1.5px 0;"><span class="meta-label">Tanggal</span>: {{ $data['document_date'] ?? '-' }}</div>
        <div style="margin: 1.5px 0;"><span class="meta-label">Berlaku s/d tanggal</span>: {{ $data['document_date_end'] ?? '-' }}</div>

        {{-- Memperhatikan & Mengingat --}}
        <table style="width: 100%; border-collapse: collapse; margin-top: 5px;">
            <tr>
                <td style="width: 130px; vertical-align: top; padding: 1.5px 0;">Memperhatikan</td>
                <td style="width: 12px; vertical-align: top; padding: 1.5px 0;">:</td>
                <td style="vertical-align: top; padding: 1.5px 0;">
                    Surat Permohonan {{ $data['company_name'] ?? '-' }}<br>
                    Nomor : {{ $data['application_letter_number'] ?? '-' }}<br>
                    Tanggal : {{ $data['application_letter_date'] ?? '-' }}<br>
                    Tentang Permohonan Pemenuhan CMS
                </td>
            </tr>
            <tr>
                <td style="width: 130px; vertical-align: top; padding: 3px 0 1.5px 0;">Mengingat</td>
                <td style="width: 12px; vertical-align: top; padding: 3px 0 1.5px 0;">:</td>
                <td style="vertical-align: top; padding: 3px 0 1.5px 0;">
                    Prosedur No. {{ $data['procedure_number'] ?? 'MAC-IMS-08' }} tentang {{ $data['procedure_subject'] ?? 'Pengelolaan KPLH Perusahaan Jasa Pertambangan' }}
                </td>
            </tr>
        </table>

        {{-- MEMUTUSKAN --}}
        <div style="text-align: center; font-weight: bold; font-size: 10.5pt; margin: 6px 0 4px 0; letter-spacing: 0.5px;">
            MEMUTUSKAN
        </div>

        {{-- 1. Nama Perusahaan --}}
        <table style="width: 100%; border-collapse: collapse; margin: 1.5px 0;">
            <tr>
                <td style="width: 20px; font-weight: bold; vertical-align: top; padding: 1px 0;">1.</td>
                <td style="width: 170px; font-weight: bold; vertical-align: top; padding: 1px 0;">Nama Perusahaan</td>
                <td style="width: 12px; vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;"><strong>{{ $data['company_name'] ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">Alamat</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['company_address'] ?? '-' }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">No.Telp/Fax/Email</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['company_phone'] ?? ($data['company_phone_email'] ?? '-') }}</td>
            </tr>
        </table>

        {{-- 2. Profil PJO --}}
        <table style="width: 100%; border-collapse: collapse; margin: 2px 0;">
            <tr>
                <td style="width: 20px; font-weight: bold; vertical-align: top; padding: 1px 0;">2.</td>
                <td style="font-weight: bold; vertical-align: top; padding: 1px 0;" colspan="3">Profil PJO</td>
            </tr>
            <tr>
                <td></td>
                <td style="width: 170px; vertical-align: top; padding: 1px 0;">Nama PJO</td>
                <td style="width: 12px; vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['pjo_name'] ?? '-' }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">Kompetensi PJO</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['pjo_competence'] ?? '-' }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">Nomor Sertifikat</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['pjo_cert_number'] ?? '-' }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">Masa Berlaku Sertifikat</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['pjo_cert_expiry'] ?? '-' }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">Nomor Telepon PJO</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['pjo_phone_email'] ?? '-' }}</td>
            </tr>
        </table>

        {{-- 3. Bidang Usaha Mitra Kerja --}}
        <table style="width: 100%; border-collapse: collapse; margin: 2px 0;">
            <tr>
                <td style="width: 20px; font-weight: bold; vertical-align: top; padding: 1px 0;">3.</td>
                <td style="font-weight: bold; vertical-align: top; padding: 1px 0;" colspan="3">Bidang Usaha Mitra Kerja</td>
            </tr>
            <tr>
                <td></td>
                <td style="width: 170px; vertical-align: top; padding: 1px 0;">No. Ijin Usaha</td>
                <td style="width: 12px; vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">
                    {{ $data['nib_number'] ?? '-' }} (NIB)
                    @if(!empty($data['iujp_number']) && $data['iujp_number'] !== '-')
                        <br>{{ $data['iujp_number'] }} (IUJP)
                    @endif
                </td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">Tanggal Terbit</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['license_start_date'] ?? '-' }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;">Tanggal Berakhir</td>
                <td style="vertical-align: top; padding: 1px 0;">:</td>
                <td style="vertical-align: top; padding: 1px 0;">{{ $data['license_end_date'] ?? 'Selama menjalankan kegiatan usaha' }}</td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 2px 0;" colspan="3">
                    Keterangan Bidang Usaha Mitra Kerja :
                    <table class="table-bordered" style="margin-top: 3px; font-size: 7.5pt;">
                        <thead>
                            <tr>
                                <th style="width: 9%;">No. KBLI</th>
                                <th style="width: 20%;">Jenis Usaha</th>
                                <th style="width: 22%;">Bidang Usaha/Sifat Usaha</th>
                                <th style="width: 37%;">Sub Bidang/Sub Klasifikasi</th>
                                <th style="width: 12%;">Risiko</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (!empty($data['business_fields']) && count($data['business_fields']) > 0)
                                @php
                                    $fields = $data['business_fields'];
                                    $count  = count($fields);
                                    $firstKbli    = $fields[0]['kbli'] ?? '-';
                                    $firstJenis   = $fields[0]['jenis_usaha'] ?? '-';
                                    $allSameKbli  = collect($fields)->every(fn($f) => ($f['kbli'] ?? '-') === $firstKbli);
                                    $allSameJenis = collect($fields)->every(fn($f) => ($f['jenis_usaha'] ?? '-') === $firstJenis);
                                @endphp
                                @foreach ($fields as $i => $field)
                                    <tr>
                                        @if ($allSameKbli && $count > 1)
                                            @if ($i === 0)
                                                <td rowspan="{{ $count }}" style="vertical-align: middle; text-align: center;">{{ $firstKbli }}</td>
                                            @endif
                                        @else
                                            <td style="vertical-align: top; text-align: center;">{{ $field['kbli'] ?? '-' }}</td>
                                        @endif

                                        @if ($allSameJenis && $count > 1)
                                            @if ($i === 0)
                                                <td rowspan="{{ $count }}" style="vertical-align: middle;">{{ $firstJenis }}</td>
                                            @endif
                                        @else
                                            <td style="vertical-align: top;">{{ $field['jenis_usaha'] ?? '-' }}</td>
                                        @endif

                                        <td style="vertical-align: top;">{{ $field['bidang_usaha'] ?? '-' }}</td>
                                        <td style="vertical-align: top;">
                                            @if (is_array($field['sub_bidang_list'] ?? null))
                                                <ul style="margin: 0; padding-left: 12px;">
                                                    @foreach ($field['sub_bidang_list'] as $sub)
                                                        <li>{{ $sub }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                {!! nl2br(e($field['sub_bidang'] ?? '-')) !!}
                                            @endif
                                        </td>
                                        <td style="vertical-align: top; text-align: center;">{{ $field['risiko'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td style="text-align: center;">-</td>
                                    <td>-</td>
                                    <td>-</td>
                                    <td>-</td>
                                    <td style="text-align: center;">-</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        {{-- 4. Kegiatan Mitra Kerja --}}
        @php
            $cat = $data['company_category'] ?? 'Subkontraktor Tunggal';
            $isUtama    = in_array($cat, ['Kontraktor Utama', 'PJP Utama']);
            $isLangsung = in_array($cat, ['Kontraktor Langsung', 'PJP Langsung']);
            $isTunggal  = in_array($cat, ['Subkontraktor Tunggal', 'PJP Tunggal']);
            $isBersama  = in_array($cat, ['Kontraktor Bersama', 'PJP Bersama']);
        @endphp
        <table style="width: 100%; border-collapse: collapse; margin: 2px 0;">
            <tr>
                <td style="width: 20px; font-weight: bold; vertical-align: top; padding: 1px 0;">4.</td>
                <td style="font-weight: bold; vertical-align: top; padding: 1px 0;" colspan="3">Kegiatan Mitra Kerja Sesuai dengan Kontrak Kerja</td>
            </tr>

            {{-- a. Kategori Perusahaan --}}
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 1px 0;" colspan="3">
                    a. Kategori Perusahaan :
                    <table style="width: 100%; border-collapse: collapse; margin-top: 2px; font-size: 8pt;">
                        <tr>
                            <td style="width: 25px; border: 1px solid #000; text-align: center; font-weight: bold; padding: 1.5px 0;">
                                {!! $isUtama ? '&#10003;' : '&nbsp;' !!}
                            </td>
                            <td style="width: 12px; text-align: center; padding: 1.5px 2px;">:</td>
                            <td style="border: 1px solid #000; padding: 1.5px 6px;">PJP Utama</td>
                        </tr>
                        <tr>
                            <td style="width: 25px; border: 1px solid #000; text-align: center; font-weight: bold; padding: 1.5px 0;">
                                {!! $isLangsung ? '&#10003;' : '&nbsp;' !!}
                            </td>
                            <td style="width: 12px; text-align: center; padding: 1.5px 2px;">:</td>
                            <td style="border: 1px solid #000; padding: 1.5px 6px;">PJP Langsung</td>
                        </tr>
                        <tr>
                            <td style="width: 25px; border: 1px solid #000; text-align: center; font-weight: bold; padding: 1.5px 0;">
                                {!! $isTunggal ? '&#10003;' : '&nbsp;' !!}
                            </td>
                            <td style="width: 12px; text-align: center; padding: 1.5px 2px;">:</td>
                            <td style="border: 1px solid #000; padding: 1.5px 6px;">PJP Tunggal</td>
                        </tr>
                        <tr>
                            <td style="width: 25px; border: 1px solid #000; text-align: center; font-weight: bold; padding: 1.5px 0;">
                                {!! $isBersama ? '&#10003;' : '&nbsp;' !!}
                            </td>
                            <td style="width: 12px; text-align: center; padding: 1.5px 2px;">:</td>
                            <td style="border: 1px solid #000; padding: 1.5px 6px;">PJP Bersama</td>
                        </tr>
                    </table>
                </td>
            </tr>

            {{-- b. Kontrak Owner/User --}}
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 2px 0 1px 0;" colspan="3">
                    b. Kontrak Owner/User :
                    <table class="table-bordered" style="margin-top: 2px; font-size: 7.5pt;">
                        <thead>
                            <tr>
                                <th style="width: 17%;">Tingkatan Perusahaan</th>
                                <th style="width: 18%;">Dept {{ $data['issuing_company'] ?? 'PT DemoSite Coal' }}</th>
                                <th style="width: 18%;">Kontraktor</th>
                                <th style="width: 18%;">Sub Kontraktor</th>
                                <th style="width: 14%;">Sub-Sub Kontraktor</th>
                                <th style="width: 15%;">Sub-Sub-Sub Kontraktor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (!empty($data['contract_hierarchy']) && is_array($data['contract_hierarchy']))
                                @foreach ($data['contract_hierarchy'] as $row)
                                    <tr>
                                        <td style="text-align: center;">{{ $row['level'] ?? '-' }}</td>
                                        <td style="text-align: center;">{{ $row['dept'] ?? '-' }}</td>
                                        <td style="text-align: center;">{{ $row['contractor'] ?? '-' }}</td>
                                        <td style="text-align: center;">{{ $row['sub_kontraktor'] ?? ($row['sub_contractor'] ?? '-') }}</td>
                                        <td style="text-align: center;">{{ $row['sub_sub_kontraktor'] ?? ($row['sub_sub_contractor'] ?? '-') }}</td>
                                        <td style="text-align: center;">{{ $row['sub_sub_sub_kontraktor'] ?? ($row['sub_sub_sub_contractor'] ?? '-') }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td style="text-align: center;">{{ $data['contract_level'] ?? 'PJP Tingkat 1' }}</td>
                                    <td style="text-align: center;">{{ $data['owner_dept'] ?? 'Mining & Engineering Dept' }}</td>
                                    <td style="text-align: center;">{{ $data['contractor_name'] ?? ($data['company_name'] ?? '-') }}</td>
                                    <td style="text-align: center;">{{ $data['sub_contractor'] ?? '-' }}</td>
                                    <td style="text-align: center;">{{ $data['sub_sub_contractor'] ?? '-' }}</td>
                                    <td style="text-align: center;">{{ $data['sub_sub_sub_contractor'] ?? '-' }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </td>
            </tr>

            {{-- c. Jenis Kegiatan --}}
            <tr>
                <td></td>
                <td style="vertical-align: top; padding: 2px 0 1px 0;" colspan="3">
                    c. Jenis Kegiatan :
                    <table class="table-bordered" style="margin-top: 2px; font-size: 7.5pt;">
                        <thead>
                            <tr>
                                <th style="width: 28%;">Kontrak Owner/User</th>
                                <th style="width: 72%;">Jenis Kegiatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="vertical-align: top; text-align: left; font-weight: bold;">
                                    {{ $data['contract_user'] ?? ($data['issuing_company'] ?? '-') }}
                                </td>
                                <td style="vertical-align: top; text-align: left;">
                                    <div>{!! nl2br(e($data['activities_list'] ?? '-')) !!}</div>
                                    <div style="margin-top: 4px;">
                                        <strong>Kontrak : {{ $data['owner_contract_info'] ?? '-' }}</strong>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

    </div>

    {{-- ── HALAMAN 2 ────────────────────────────────────────────────────── --}}
    <div class="page-break"></div>

    <div class="page-content" style="padding-top: 4px;">

        {{-- Keterangan --}}
        <div style="font-weight: bold; margin-bottom: 4px; font-size: 9pt;">Keterangan :</div>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 8.5pt;">
            <tr>
                <td style="width: 80px; vertical-align: top; padding: 3px 0;">Pertama</td>
                <td style="width: 14px; vertical-align: top; padding: 3px 0;">:</td>
                <td style="vertical-align: top; padding: 3px 0;">
                    Memberikan Izin Untuk Bekerja di Lokasi Kerja PKP2B {{ $data['issuing_company'] ?? 'PT. DemoSite Coal' }}
                </td>
            </tr>
            <tr>
                <td style="width: 80px; vertical-align: top; padding: 3px 0;">Kedua</td>
                <td style="width: 14px; vertical-align: top; padding: 3px 0;">:</td>
                <td style="vertical-align: top; padding: 3px 0;">
                    Sertifikat Pemenuhan CSMS berlaku selama {{ $data['validity_period'] ?? '3 (tiga) Tahun' }} terhitung sejak tanggal diterbitkan
                </td>
            </tr>
            <tr>
                <td style="width: 80px; vertical-align: top; padding: 3px 0;">Ketiga</td>
                <td style="width: 14px; vertical-align: top; padding: 3px 0;">:</td>
                <td style="vertical-align: top; padding: 3px 0;">
                    Apabila ternyata terdapat kekeliruan dalam pemberian Surat Pemenuhan CMS ini dikemudian hari, akan diadakan peninjauan dan/atau pembetulan sebagaimana mestinya.
                </td>
            </tr>
        </table>

        {{-- Tanda Tangan & Verifikasi --}}
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <tr>
                {{-- Kolom Kiri: Penandatangan KTT & Stamp --}}
                <td style="width: 58%; vertical-align: top;">
                    <div style="font-weight: bold; font-size: 10pt; margin-bottom: 2px;">
                        {{ strtoupper($data['issuing_company'] ?? 'PT DEMOSITE COAL') }}
                    </div>

                    {{-- Area Tanda Tangan & Cap --}}
                    <div style="position: relative; height: 95px; width: 100%;">
                        @if (!empty($data['stamp_image']) && file_exists($data['stamp_image']))
                            <img src="{{ $data['stamp_image'] }}"
                                style="position: absolute; left: 15px; top: 0px; width: 85px; height: 85px;"
                                alt="Stamp" />
                        @endif
                    </div>

                    <div style="font-weight: bold; font-size: 9.5pt; text-decoration: underline;">
                        {{ $data['ktt_name'] ?? 'Rahmad Taufik Siregar' }}
                    </div>
                    <div style="font-size: 9pt; font-weight: bold; margin-top: 1.5px;">
                        NIK: {{ $data['ktt_nik'] ?? '16100478' }}
                    </div>
                    <div style="font-size: 9pt; margin-top: 1.5px;">
                        {{ $data['ktt_position'] ?? 'Pjs Kepala Teknik Tambang' }}
                    </div>
                </td>

                {{-- Kolom Kanan: Kotak Verifikasi QR Code --}}
                <td style="width: 42%; vertical-align: top; text-align: right;">
                    <div style="display: inline-block; border: 1px solid #999; padding: 8px; width: 130px; height: 125px; text-align: center; background: #fff;">
                        <img src="{{ $data['qrcode'] }}" style="width: 105px; height: 105px;" alt="QR Code" />
                    </div>
                    <div style="font-size: 7pt; color: #666; margin-top: 3px; text-align: right; padding-right: 5px;">
                        Dokumen ini sah terverifikasi secara elektronik
                    </div>
                </td>
            </tr>
        </table>

    </div>

</body>

</html>
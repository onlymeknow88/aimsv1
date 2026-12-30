@extends('audit::exports.layout')
@section('title', 'Berita Acara Hasil Pelaksanaan Tahapan Awal Audit Internal SMKP')
@section('content')
@php($d = $report?->detail)
<h2>1. Informasi Pelaksanaan Audit SMKP — Data Perusahaan Auditee</h2>
<table class="meta">
    <tr><td width="220">Jenis Perizinan</td><td>: {{ $d?->permission_type ?? '-' }}</td></tr>
    <tr><td>Jenis Komoditas</td><td>: {{ $d?->commodity_type ?? '-' }}</td></tr>
    <tr><td>Jumlah Pekerja (Manpower)</td><td>: {{ $d?->total_man_power ?? '-' }}</td></tr>
    <tr><td>Mandays</td><td>: {{ $d?->man_days ?? '-' }} (Total: {{ $d?->total_man_days ?? '-' }},
        Tahap I: {{ $d?->first_step_total_man_days ?? '-' }}, Tahap II: {{ $d?->second_step_total_man_days ?? '-' }})</td></tr>
</table>
<h2>Data Kinerja Keselamatan</h2>
<table>
    <tr><th>Indikator</th><th>Nilai</th></tr>
    @forelse(($d?->safetyPerformances ?? []) as $s)
    <tr><td>{{ $s->name }}</td><td>{{ $s->pivot?->value ?? '-' }}</td></tr>
    @empty
    <tr><td colspan="2">Belum ada data.</td></tr>
    @endforelse
</table>
<h2>Dasar Faktor Penyesuaian</h2>
<table>
    <tr><th>Faktor</th><th>Ya/Tidak</th></tr>
    @forelse(($d?->adjustmentFactors ?? []) as $a)
    <tr><td>{{ $a->name }}</td><td>{{ ($a->pivot?->value ?? '') === '1' || ($a->pivot?->value ?? '') === 1 ? 'Ya' : 'Tidak' }}</td></tr>
    @empty
    <tr><td colspan="2">Belum ada data.</td></tr>
    @endforelse
</table>
<h2>2A. Penetapan Tim Audit Tahap I</h2>
<table class="meta">
    <tr><td width="220">Nomor Surat Pengangkatan</td><td>: {{ $d?->appointment_letter_number ?? '-' }}</td></tr>
    <tr><td>Tanggal Surat</td><td>: {{ $d?->letter_date ? \Carbon\Carbon::parse($d->letter_date)->format('d-m-Y') : '-' }}</td></tr>
    <tr><td>Tanggal Kontak Awal</td><td>: {{ $d?->initial_contact_date ? \Carbon\Carbon::parse($d->initial_contact_date)->format('d-m-Y') : '-' }}</td></tr>
    <tr><td>Media</td><td>: {{ $d?->media ?? '-' }}</td></tr>
    <tr><td>Delegasi Auditi</td><td>: {{ $d?->auditi_delegation ?? '-' }} ({{ $d?->auditi_delegation_position ?? '-' }})</td></tr>
</table>
<h2>2C. Penentuan Kelayakan Audit</h2>
<table>
    <tr><th>Aspek</th><th>Status</th></tr>
    @foreach(['organizational_profile' => 'Profil Organisasi', 'risk_profile' => 'Profil Risiko', 'safety_performance_data' => 'Data Kinerja', 'auditi_collaboration' => 'Kerjasama Auditi', 'time_availability' => 'Ketersediaan Waktu', 'other_resources_availability' => 'Ketersediaan Sumberdaya', 'fulfillment_of_safety' => 'Pemenuhan Persyaratan'] as $k => $label)
    <tr><td>{{ $label }}</td><td>{{ $d?->$k ?? '-' }}</td></tr>
    @endforeach
    <tr><td><strong>Status Kelayakan</strong></td><td><strong>{{ $d?->eligibility_status ?? '-' }}</strong></td></tr>
</table>
<h2>2D. Penentuan Kecukupan Dokumentasi</h2>
<table>
    <tr><th>Elemen</th><th>Status</th></tr>
    @for($i = 1; $i <= 7; $i++)
    <tr><td>Elemen {{ ['I','II','III','IV','V','VI','VII'][$i-1] }}</td><td>{{ $d?->{"element_{$i}"} ?? '-' }}</td></tr>
    @endfor
    <tr><td><strong>Evaluasi Kecukupan</strong></td><td><strong>{{ $d?->evaluation_of_documentation ?? '-' }}</strong></td></tr>
</table>
@foreach($riskTables as $key => $title)
<h2>{{ $title }}</h2>
<table>
    <tr><th width="30">No</th><th>Kegiatan</th><th>Risiko</th><th>Nilai Risiko</th></tr>
    @forelse(($data_tables[$key] ?? []) as $i => $r)
    <tr><td>{{ $i + 1 }}</td><td>{{ $r['activity'] ?? '-' }}</td><td>{{ $r['risk'] ?? '-' }}</td><td>{{ $r['risk_value'] ?? '-' }}</td></tr>
    @empty
    <tr><td colspan="4">Belum ada data.</td></tr>
    @endforelse
</table>
@endforeach
@foreach($trendTables as $key => $title)
<h2>{{ $title }}</h2>
<table>
    <tr><th width="30">No</th><th>Uraian</th></tr>
    @forelse(($data_tables[$key] ?? []) as $i => $r)
    <tr><td>{{ $i + 1 }}</td><td>{{ implode(' — ', array_filter([$r['factor'] ?? null, $r['location'] ?? null, $r['activity'] ?? null, $r['position'] ?? null, $r['deviation'] ?? null, $r['causing'] ?? null, $r['uraian'] ?? null])) ?: '-' }}</td></tr>
    @empty
    <tr><td colspan="2">Belum ada data.</td></tr>
    @endforelse
</table>
@endforeach
<h2>Data Unjuk Kerja Peralatan</h2>
<table>
    <tr><th width="30">No</th><th>Jenis Peralatan</th><th>Physical Availability</th><th>Mechanical Availability</th></tr>
    @forelse(($data_tables['equipment'] ?? []) as $i => $r)
    <tr><td>{{ $i + 1 }}</td><td>{{ $r['equipment'] ?? '-' }}</td><td>{{ $r['physical_availability'] ?? '-' }}</td><td>{{ $r['mechanical_availability'] ?? '-' }}</td></tr>
    @empty
    <tr><td colspan="4">Belum ada data.</td></tr>
    @endforelse
</table>
<h2>Data Capaian Key Leading Indicator</h2>
<table>
    <tr><th width="30">No</th><th>Key Leading Indicator</th><th>Status Pencapaian</th></tr>
    @forelse(($data_tables['kli'] ?? []) as $i => $r)
    <tr><td>{{ $i + 1 }}</td><td>{{ $r['key_leading_indicator'] ?? '-' }}</td><td>{{ $r['status'] ?? '-' }}</td></tr>
    @empty
    <tr><td colspan="3">Belum ada data.</td></tr>
    @endforelse
</table>
<h2>Data Audit Internal (Tahun Sebelumnya)</h2>
<table>
    <tr><th width="30">No</th><th>Data Audit Internal</th><th>Keterangan</th></tr>
    @php($prevLabels = ['Capaian Nilai Audit', 'Status TL Kritikal', 'Status TL Mayor', 'Status TL Minor', 'Catatan Evaluasi Instansi Pembina'])
    @for($i = 1; $i <= 5; $i++)
    <tr><td>{{ $i }}</td><td>{{ $prevLabels[$i - 1] }}</td><td>{{ $d?->{"data_audit_{$i}"} ?? '-' }}</td></tr>
    @endfor
</table>
<h2>Daftar Masukan Pemangku Kepentingan</h2>
<table>
    <tr><th width="30">No</th><th>Masukan dari Pemangku Kepentingan</th></tr>
    @forelse(($data_tables['stakeholder_inputs'] ?? []) as $i => $r)
    <tr><td>{{ $i + 1 }}</td><td>{{ $r['stakeholder_input'] ?? '-' }}</td></tr>
    @empty
    <tr><td colspan="2">Belum ada data.</td></tr>
    @endforelse
</table>
<h2>3C. Penyiapan Dokumen Kerja</h2><table class="meta">
    <tr><td width="220">Nomor Rencana Sampling</td><td>: {{ $d?->sampling_plan_number ?? '-' }}</td></tr>
    <tr><td>Nomor Kesesuaian</td><td>: {{ $d?->audit_conformity_number ?? '-' }}</td></tr>
    <tr><td>Nomor Ketidaksesuaian</td><td>: {{ $d?->audit_non_conformity_number ?? '-' }}</td></tr>
    <tr><td>Nomor Rekap Ketidaksesuaian</td><td>: {{ $d?->non_conformity_recapitulation_number ?? '-' }}</td></tr>
    <tr><td>Nomor Rencana Tindak Lanjut</td><td>: {{ $d?->follow_up_plan_number ?? '-' }}</td></tr>
    <tr><td>Nomor Rekomendasi</td><td>: {{ $d?->recommendation_number ?? '-' }}</td></tr>
    <tr><td>Nomor Berita Acara Rapat</td><td>: {{ $d?->meeting_recording_number ?? '-' }}</td></tr>
</table>
<h2>IV. Penutup</h2>
<p>Berita Acara ini dibuat pada tanggal ……., dan diketahui oleh klien audit, tim audit, serta auditor.</p>
<table>
    <tr><th width="40">No</th><th>Penandatangan</th><th>Nama / Tanda Tangan / Tanggal</th></tr>
    <tr><td>1</td><td>Ketua Tim Audit</td><td><br><br><br></td></tr>
    <tr><td>2</td><td>Penanggung Jawab Operasional dari Auditi (khusus perusahaan jasa pertambangan)</td><td><br><br><br></td></tr>
    <tr><td>3</td><td>Kepala Teknik Tambang</td><td><br><br><br></td></tr>
</table>
<p>Catatan: untuk audit perusahaan jasa pertambangan ditandatangani Ketua Tim Audit, PJO dan KTT; untuk perusahaan pertambangan oleh Ketua Tim Audit dan KTT.</p>
@endsection

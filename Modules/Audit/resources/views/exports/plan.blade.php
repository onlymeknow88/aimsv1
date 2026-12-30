@extends('audit::exports.layout')
@section('title', 'Rencana Audit')
@section('content')
@php($d = $plan?->detail)
<h2>A. Informasi Rencana</h2>
<table class="meta">
    <tr><td width="220">Alamat</td><td>: {!! $d?->address ?? '-' !!}</td></tr>
    <tr><td>Alamat Site</td><td>: {!! $d?->site_address ?? '-' !!}</td></tr>
    <tr><td>Tujuan</td><td>: {!! $d?->purpose ?? '-' !!}</td></tr>
    <tr><td>Ruang Lingkup</td><td>: {!! $d?->audit_scope ?? '-' !!}</td></tr>
    <tr><td>Acuan Kriteria</td><td>: {!! $d?->audit_criteria_reference ?? '-' !!}</td></tr>
    <tr><td>Dokumentasi Relevan</td><td>: {!! $d?->relevant_document ?? '-' !!}</td></tr>
    <tr><td>Fasilitas</td><td>: {!! $d?->facility ?? '-' !!}</td></tr>
    <tr><td>Distribusi Laporan</td><td>: {!! $d?->reporting_distribution ?? '-' !!}</td></tr>
</table>
<h2>B. Kriteria Dikecualikan</h2>
@if(($excluded_titles ?? collect())->isEmpty())
<p>Tidak ada kriteria yang dikecualikan.</p>
@else
<table>
    <tr><th width="40">No</th><th>Kriteria</th></tr>
    @foreach($excluded_titles as $i => $t)
    <tr><td>{{ $i + 1 }}</td><td>{{ $t }}</td></tr>
    @endforeach
</table>
@endif
<h2>Pengesahan Rencana Audit</h2>
<table>
    <tr><th width="40">No</th><th>Penandatangan</th><th>Nama / Tanggal</th></tr>
    <tr><td>1</td><td>Ketua Tim Audit</td><td><br><br><br></td></tr>
    <tr><td>2</td><td>Penanggung Jawab Operasional (khusus perusahaan jasa pertambangan)</td><td><br><br><br></td></tr>
    <tr><td>3</td><td>Kepala Teknik Tambang</td><td><br><br><br></td></tr>
</table>
<p>Catatan: untuk audit perusahaan jasa pertambangan ditandatangani Ketua Tim Audit, PJO dan KTT; untuk perusahaan pertambangan oleh Ketua Tim Audit dan KTT.</p>
@endsection

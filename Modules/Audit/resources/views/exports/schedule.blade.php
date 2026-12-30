@extends('audit::exports.layout')
@section('title', 'Susunan Kegiatan Pelaksanaan Audit')
@section('content')
@forelse(($activity?->details ?? []) as $di => $day)
<h2>Hari ke-{{ $di + 1 }} — {{ $day->date ? \Carbon\Carbon::parse($day->date)->locale('id')->isoFormat('D MMMM YYYY') : '-' }}</h2>
<table>
    <tr><th width="30">No</th><th width="90">Waktu</th><th>Kegiatan</th><th width="120">Auditor</th></tr>
    @forelse(($day->schedules ?? []) as $si => $s)
    <tr>
        <td>{{ $si + 1 }}</td>
        <td>{{ $s->start_time ?? '-' }} - {{ $s->end_time ?? '-' }}</td>
        <td>
            <strong>{{ $s->title ?: $s->schedule_activity_type }}</strong>
            @if($s->description)<div>{!! $s->description !!}</div>@endif
            @if($s->location || ($s->locations ?? collect())->isNotEmpty())
            <div>Lokasi: {{ ($s->locations ?? collect())->pluck('location')->filter()->implode(', ') ?: $s->location }}</div>
            @endif
            @if($s->method)<div>Metode: {{ $s->method }}</div>@endif
            @if($s->auditee)<div>Auditee: {{ $s->auditee }}</div>@endif
            @if(($s->subCriteria ?? collect())->isNotEmpty())
            <div>Kriteria: {{ ($s->subCriteria ?? collect())->pluck('title')->implode('; ') }}</div>
            @endif
        </td>
        <td>{{ ($s->auditors ?? collect())->pluck('name')->implode(', ') ?: '-' }}</td>
    </tr>
    @empty
    <tr><td colspan="4">Belum ada jadwal.</td></tr>
    @endforelse
</table>
@empty
<p>Belum ada susunan kegiatan.</p>
@endforelse
@endsection

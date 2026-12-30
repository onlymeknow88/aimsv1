<!DOCTYPE html>
<html @if(($export_format ?? 'pdf') === 'doc') xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word"@endif>
<head>
<meta charset="utf-8">
<title>@yield('title', 'Dokumen Audit')</title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; }
    h1 { font-size: 16px; text-align: center; margin: 0 0 4px; }
    h2 { font-size: 13px; margin: 18px 0 8px; border-bottom: 1px solid #333; padding-bottom: 4px; }
    h3 { font-size: 12px; margin: 12px 0 6px; }
    .kop { text-align: center; margin-bottom: 12px; }
    .kop p { margin: 2px 0; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin: 6px 0 12px; }
    th, td { border: 1px solid #555; padding: 5px 7px; vertical-align: top; text-align: left; }
    th { background: #eee; }
    ul { list-style: disc; margin: 4px 0; padding-left: 22px; }
    ol { list-style: decimal; margin: 4px 0; padding-left: 22px; }
    li { margin: 2px 0; }
    .meta td { border: none; padding: 2px 6px 2px 0; }
    .foot { margin-top: 16px; font-size: 10px; color: #444; }
</style>
</head>
<body>
<div class="kop">
    <h1>@yield('title', 'Dokumen Audit')</h1>
    <p><strong>{{ $audit->audit_number ?? '-' }}</strong> — {{ $audit->title ?? '-' }}</p>
    <p>{{ $audit->company?->company_name ?? '-' }} &nbsp;|&nbsp; Periode:
        {{ $audit->start_at ? \Carbon\Carbon::parse($audit->start_at)->format('d-m-Y') : '-' }}
        s.d. {{ $audit->end_at ? \Carbon\Carbon::parse($audit->end_at)->format('d-m-Y') : '-' }}</p>
    <p>Dicetak: {{ $generated_at ?? '' }}</p>
</div>
@yield('content')
<p class="foot">Dokumen ini diekspor dari AIMS Modul Audit.</p>
</body>
</html>

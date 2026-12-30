@extends('audit::exports.layout')
@section('title', 'Metode dan Sampel Audit')
@section('content')
@php
$render = function ($nodes, $depth = 0) use (&$render) {
    $html = '';
    foreach (($nodes ?? []) as $n) {
        $kids = $n->children ?? collect();
        $methods = $n->sampleMethods ?? collect();
        if ($kids->isNotEmpty() || $methods->isNotEmpty()) {
            $html .= '<h3>' . e($n->title) . '</h3>';
            foreach ($methods as $m) {
                $html .= '<p><strong>Metode:</strong> ' . e($m->name) . '</p>';
                $html .= '<div>' . ($m->pivot?->sample ?: '-') . '</div>';
            }
            $html .= $render($kids, $depth + 1);
        }
    }
    return $html;
};
@endphp
@forelse(($module?->criteria ?? []) as $c)
<h2>{{ $c->title }}</h2>
{!! $render($c->subCriteria ?? []) !!}
@empty
<p>Belum ada kriteria.</p>
@endforelse
@endsection

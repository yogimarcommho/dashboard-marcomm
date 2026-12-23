@extends('layouts.app')
@section('title', 'Rekap Laporan')
@php use App\Services\Scoring; $c = fn ($v) => $v === null ? '–' : Scoring::fmt($v); @endphp
@section('content')
<div class="page-head"><div><h1>Rekap Laporan {{ $year }}</h1><p>Skor per bulan, kuartal, dan semester. Nilai tahunan = rata-rata 4 kuartal.</p></div></div>

<div class="card">
    <div class="card-head"><h2>Per kuartal & semester</h2></div>
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Anggota</th><th class="right">Q1</th><th class="right">Q2</th><th class="right">Q3</th><th class="right">Q4</th><th class="right">S1</th><th class="right">S2</th><th class="right">Tahunan</th><th>Nilai</th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr>
                <td><a href="{{ route('performance', $r['user']) }}"><b>{{ $r['user']->name }}</b></a></td>
                @foreach ([1, 2, 3, 4] as $q)<td class="right">{{ $c($r['q'][$q]) }}</td>@endforeach
                <td class="right">{{ $c($r['s'][1]) }}</td><td class="right">{{ $c($r['s'][2]) }}</td>
                <td class="right"><b>{{ $c($r['year']) }}</b></td>
                <td>@include('partials.grade', ['score' => $r['year']])</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Per bulan</h2><p>Laporan yang sudah disubmit atau disetujui</p></div>
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Anggota</th>@foreach (Scoring::MONTHS_SHORT as $n)<th class="right">{{ $n }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr><td><b>{{ $r['user']->name }}</b></td>
                @foreach ($r['monthly'] as $v)
                    <td class="right">@if ($v === null)<span class="muted">–</span>@else<span class="chip {{ Scoring::gradeTone($v) }}">{{ Scoring::fmt($v) }}</span>@endif</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Penilaian {{ $year }} {{ $user->name }}</title>
@php
    use App\Services\Scoring;
    $p = $d['periods'];
    $c = fn ($v) => $v === null ? '–' : Scoring::fmt($v) . '%';
    $bg = fn ($v) => $v === null ? '#FFFFFF' : ($v >= 100 ? '#D7EFDF' : ($v >= 90 ? '#DCE8FA' : ($v >= 80 ? '#FFEBC7' : '#FBD5D9')));
@endphp
<style>
    @page { margin: 22px 28px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1A1F27; }
    h1 { font-size: 17px; margin: 0; }
    h2 { font-size: 11px; margin: 9px 0 4px; padding-bottom: 2px; border-bottom: 1.5px solid #EB0A1E; }
    table { width: 100%; border-collapse: collapse; }
    .grid td { border: 1px solid #D5D9E0; padding: 3px 5px; }
    .grid th { border: 1px solid #D5D9E0; padding: 3px 5px; background: #F4F5F7; text-align: left; font-size: 9px; }
    .heat td, .heat th { font-size: 7.5px; padding: 2px 2px; text-align: center; }
    .heat td.name, .heat th.name { text-align: left; font-size: 8px; }
    .muted { color: #5B6472; }
    .box { border: 1px solid #D5D9E0; padding: 5px 8px; min-height: 18px; white-space: pre-line; }
    .grade { font-size: 24px; font-weight: bold; }
    .right { text-align: right; }
</style>
</head>
<body>
<table>
    <tr>
        <td style="width:60%">
            <div style="color:#EB0A1E;font-weight:bold;font-size:11px">TUNAS AUTO GRAHA · MARCOMM</div>
            <h1>Lembar Penilaian Kinerja {{ $year }}</h1>
            <div class="muted">Berdasarkan KPI Tim Marcomm {{ $year }}</div>
        </td>
        <td style="width:40%" class="right">
            <div class="muted">Status: <b>{{ $a->isFinal() ? 'FINAL' : 'DRAFT' }}</b></div>
            <div class="muted">Dicetak {{ now()->translatedFormat('j F Y H:i') }}</div>
        </td>
    </tr>
</table>

<table class="grid" style="margin-top:12px">
    <tr><th style="width:18%">Nama</th><td style="width:32%"><b>{{ $user->name }}</b></td><th style="width:18%">Nilai sistem</th><td>{{ $c($p['year']) }} @if ($p['year'] !== null)(Nilai {{ Scoring::grade($p['year']) }})@endif</td></tr>
    <tr><th>Jabatan</th><td>{{ $user->position }}</td><th>Nilai akhir</th><td><span class="grade">{{ $a->grade() ?? '–' }}</span> {{ $a->final_grade ? '(ditetapkan penilai)' : '' }}</td></tr>
    <tr><th>Rekomendasi</th><td colspan="3">{{ $a->recommendation ?? '–' }}</td></tr>
</table>

<h2>Skor per periode</h2>
<table class="grid">
    <tr><th>Q1</th><th>Q2</th><th>Q3</th><th>Q4</th><th>Semester 1</th><th>Semester 2</th><th>Tahunan (rata-rata 4 kuartal)</th></tr>
    <tr>@foreach ([1, 2, 3, 4] as $q)<td style="background:{{ $bg($p['q'][$q]) }}">{{ $c($p['q'][$q]) }}</td>@endforeach
        <td>{{ $c($p['s'][1]) }}</td><td>{{ $c($p['s'][2]) }}</td><td><b>{{ $c($p['year']) }}</b></td></tr>
</table>

<h2>Skor bulanan</h2>
<table class="grid">
    <tr>@foreach (Scoring::MONTHS_SHORT as $n)<th style="text-align:center">{{ $n }}</th>@endforeach</tr>
    <tr>@foreach ($d['monthly'] as $v)<td style="text-align:center;background:{{ $bg($v) }}">{{ $v === null ? '–' : Scoring::fmt($v) }}</td>@endforeach</tr>
</table>

<h2>Pencapaian KPI × bulan (%)</h2>
<table class="grid heat">
    <tr><th class="name">KPI</th><th>Bobot</th>@foreach (Scoring::MONTHS_SHORT as $n)<th>{{ $n }}</th>@endforeach<th>Rata2</th></tr>
    @foreach ($d['heat'] as $r)
        <tr><td class="name">{{ $r['kpi']->name }}</td><td>{{ Scoring::fmt($r['kpi']->weight) }}%</td>
            @foreach (range(1, 12) as $m)@php $v = $r['months'][$m] ?? null; @endphp<td style="background:{{ $bg($v) }}">{{ $v === null ? '·' : round($v) }}</td>@endforeach
            <td style="background:{{ $bg($r['avg']) }}"><b>{{ $r['avg'] === null ? '–' : round($r['avg']) }}</b></td></tr>
    @endforeach
</table>
<div class="muted" style="margin-top:3px;font-size:8px">Pencapaian per KPI dibatasi {{ Scoring::fmt(Scoring::cap()) }}%. Titik = KPI tidak dinilai atau laporan belum disubmit.</div>

<h2>Disiplin kerja</h2>
<table class="grid">
    <tr><th>Laporan bulanan tepat waktu</th><td>{{ $d['submittedOnTime'] }} dari {{ $d['reportCount'] }}</td>
        <th>Tugas dari Marcomm tepat waktu</th><td>{{ $d['delegated']['onTime'] }} dari {{ $d['delegated']['total'] }}</td></tr>
    <tr><th>Job SLA tepat waktu</th><td>{{ $d['jobs']['total'] ? $d['jobs']['onTime'] . ' dari ' . $d['jobs']['total'] : '–' }}</td>
        <th>Tugas di luar KPI dicatat</th><td>{{ $d['personal'] }}</td></tr>
</table>

<h2>Kekuatan</h2>
<div class="box">{{ $a->strengths ?: '–' }}</div>
<h2>Area perbaikan</h2>
<div class="box">{{ $a->improvements ?: '–' }}</div>
<h2>Catatan penilai</h2>
<div class="box">{{ $a->notes ?: '–' }}</div>

<table style="margin-top:14px;page-break-inside:avoid">
    <tr>
        <td style="width:50%;text-align:center">Penilai<br><br><br><b>{{ $a->decider->name ?? 'Head Marketing' }}</b><br><span class="muted">Head Marketing</span></td>
        <td style="width:50%;text-align:center">Yang dinilai<br><br><br><b>{{ $user->name }}</b><br><span class="muted">{{ $user->position }}</span></td>
    </tr>
</table>
<div class="muted" style="margin-top:8px;font-size:8px">Skala nilai: {{ collect(Scoring::gradeScale())->map(fn ($v, $k) => $k . ' ≥ ' . $v)->implode(' · ') }}. Skor dibulatkan sebelum ditentukan nilainya.</div>
</body>
</html>

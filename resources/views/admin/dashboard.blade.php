@extends('layouts.app')
@section('title', 'Dashboard Tim')
@php use App\Services\Scoring; @endphp
@section('content')
<div class="page-head">
    <div><h1>Dashboard Tim</h1><p>Performa KPI {{ $staffCount }} anggota Marcomm · {{ Scoring::MONTHS[$month] }} {{ $year }}</p></div>
    <form method="GET" class="actions">
        <label class="f">Bulan
            <select name="bulan" onchange="this.form.submit()">
                @foreach (Scoring::MONTHS as $m => $n)<option value="{{ $m }}" @selected($m === $month)>{{ $n }} {{ $year }}</option>@endforeach
            </select>
        </label>
    </form>
</div>

@if ($missing)
    <div class="alert warn" role="status">
        <b>KPI yang belum disubmit · {{ Scoring::MONTHS[$month] }} {{ $year }}</b>
        (batas {{ $deadline->translatedFormat('j F Y') }}, review tanggal {{ \App\Models\Setting::get('review_day') }})
        <ul>
            @foreach ($missing as $m)
                <li><b>{{ $m['user']->name }}</b> ({{ $m['status'] }}): {{ $m['kpis'] ? implode(', ', array_slice($m['kpis'], 0, 6)) . (count($m['kpis']) > 6 ? ', +' . (count($m['kpis']) - 6) . ' lainnya' : '') : 'menunggu submit' }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid g4">
    <div class="card stat"><div class="label">Skor rata-rata tim</div><div class="value">{{ $teamAvg === null ? '–' : Scoring::fmt($teamAvg) . '%' }}</div><div class="note">@include('partials.grade', ['score' => $teamAvg])</div></div>
    <div class="card stat"><div class="label">Laporan masuk</div><div class="value">{{ $submittedCount }} / {{ $staffCount }}</div><div class="note">Batas submit {{ $deadline->format('d/m/Y') }}</div></div>
    <div class="card stat"><div class="label">Menunggu review</div><div class="value" style="color:{{ $waiting ? '#C8001A' : 'inherit' }}">{{ $waiting }}</div><div class="note"><a href="{{ route('admin.review.index') }}">Buka review →</a></div></div>
    <div class="card stat"><div class="label">Skor di bawah 80%</div><div class="value">{{ $below80 }}</div><div class="note">Perlu perhatian</div></div>
</div>

<div class="grid g2">
    <div class="card">
        <div class="card-head"><div><h2>Skor per orang · {{ Scoring::MONTHS[$month] }}</h2><p>Hanya laporan yang sudah disubmit</p></div></div>
        @foreach ($rows as $r)
            <div style="display:grid;grid-template-columns:90px 1fr 70px;gap:10px;align-items:center;margin-bottom:10px">
                <a href="{{ route('performance', $r['user']) }}?bulan={{ $month }}" style="color:#1A1F27;text-decoration:none">{{ $r['user']->name }}</a>
                @if ($r['score'] === null)<span class="small muted">Belum ada skor</span>@else @include('partials.bar', ['value' => $r['score']]) @endif
                <span>@include('partials.grade', ['score' => $r['score']])</span>
            </div>
        @endforeach
    </div>
    <div class="card">
        <div class="card-head"><div><h2>Tren skor tim {{ $year }}</h2><p>Rata-rata skor tim per bulan</p></div></div>
        @include('partials.trend', ['values' => $trend, 'label' => 'Tren skor tim'])
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Status laporan {{ Scoring::MONTHS[$month] }} {{ $year }}</h2><a href="{{ route('admin.review.index') }}">Halaman review →</a></div>
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Nama</th><th>Peran</th><th class="right">Skor</th><th>Nilai</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr>
                <td><b>{{ $r['user']->name }}</b></td>
                <td class="muted">{{ $r['user']->position }}</td>
                <td class="right">{{ $r['score'] === null ? '–' : Scoring::fmt($r['score']) . '%' }}</td>
                <td>@include('partials.grade', ['score' => $r['score']])</td>
                <td>@include('partials.status', ['status' => $r['report']->status ?? 'none'])</td>
                <td class="right">
                    @if ($r['report'] && $r['report']->status === 'submitted')<a href="{{ route('admin.review.show', $r['report']) }}">Review</a>
                    @else<a href="{{ route('performance', $r['user']) }}?bulan={{ $month }}">Lihat</a>@endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection

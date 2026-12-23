@extends('layouts.app')
@section('title', 'Performa ' . $user->name)
@php
    use App\Services\Scoring;
    $cur = $monthly[$month] ?? null;
    $isAdmin = auth()->user()->isAdmin();
@endphp
@section('content')
<div class="page-head">
    <div style="display:flex;align-items:center;gap:14px">
        <div class="avatar" style="width:46px;height:46px;font-size:16px;background:{{ $user->color }}">{{ $user->initials() }}</div>
        <div><h1>{{ $isAdmin ? 'Performa ' . $user->name : 'Performa Saya' }}</h1><p>{{ $user->position }} · {{ $year }}</p></div>
    </div>
    <form method="GET" class="actions" action="{{ route('performance', $isAdmin ? $user : null) }}">
        @if ($isAdmin)
            <label class="f">Anggota
                <select onchange="window.location='{{ url('/performa') }}/'+this.value+'?bulan={{ $month }}'">
                    @foreach ($staffList as $s)<option value="{{ $s->id }}" @selected($s->id === $user->id)>{{ $s->name }}</option>@endforeach
                </select>
            </label>
        @endif
        <label class="f">Bulan
            <select name="bulan" onchange="this.form.submit()">
                @foreach (Scoring::MONTHS as $m => $n)<option value="{{ $m }}" @selected($m === $month)>{{ $n }} {{ $year }}</option>@endforeach
            </select>
        </label>
    </form>
</div>

@if ($appraisal && $appraisal->isFinal())
    <div class="alert ok" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center">
        <span><b>Penilaian akhir {{ $year }}: Nilai {{ $appraisal->grade() }}</b> · {{ $appraisal->recommendation }} · ditetapkan {{ $appraisal->finalized_at->translatedFormat('j F Y') }}</span>
        <span class="actions">@if ($isAdmin)<a class="btn sm" href="{{ route('admin.appraisal.show', $user) }}">Buka penilaian</a>@endif<a class="btn sm primary" href="{{ route('appraisal.pdf', $user) }}">Unduh PDF</a></span>
    </div>
@elseif ($isAdmin)
    <div class="actions" style="justify-content:flex-start"><a class="btn sm" href="{{ route('admin.appraisal.show', $user) }}">Penilaian akhir tahun {{ $user->name }} →</a></div>
@endif

<div class="grid g4">
    <div class="card stat"><div class="label">Skor {{ Scoring::MONTHS[$month] }}</div><div class="value">{{ $cur === null ? '–' : Scoring::fmt($cur) . '%' }}</div><div class="note">@include('partials.grade', ['score' => $cur])</div></div>
    @php $qi = (int) ceil($month / 3); $si = $month <= 6 ? 1 : 2; @endphp
    <div class="card stat"><div class="label">Rata-rata Q{{ $qi }}</div><div class="value">{{ $periods['q'][$qi] === null ? '–' : Scoring::fmt($periods['q'][$qi]) . '%' }}</div><div class="note">@include('partials.grade', ['score' => $periods['q'][$qi]])</div></div>
    <div class="card stat"><div class="label">Rata-rata Semester {{ $si }}</div><div class="value">{{ $periods['s'][$si] === null ? '–' : Scoring::fmt($periods['s'][$si]) . '%' }}</div><div class="note">@include('partials.grade', ['score' => $periods['s'][$si]])</div></div>
    <div class="card stat"><div class="label">Nilai tahunan sementara</div><div class="value">{{ $periods['year'] === null ? '–' : Scoring::fmt($periods['year']) . '%' }}</div><div class="note">Rata-rata kuartal yang sudah berjalan</div></div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Tren skor bulanan</h2><p>Garis putus-putus = 100% (batas nilai A)</p></div></div>
    @include('partials.trend', ['values' => $monthly, 'color' => $user->color])
</div>

<div class="card">
    <div class="card-head">
        <div><h2>Rincian KPI {{ Scoring::MONTHS[$month] }} {{ $year }}</h2><p>KPI project yang belum jatuh tempo tidak ikut dihitung bulan ini.</p></div>
        @if ($report) @include('partials.status', ['status' => $report->status]) @endif
    </div>
    @if (!$report || $report->items->isEmpty())
        <p class="muted">Belum ada laporan untuk bulan ini.@if (!$isAdmin) <a href="{{ route('reports.edit', $month) }}">Isi laporan</a>@endif</p>
    @else
        @php $score = Scoring::reportScore($report); @endphp
        <div class="table-wrap">
        <table class="t">
            <thead><tr><th>KPI</th><th class="right">Bobot</th><th>Target</th><th>Realisasi</th><th style="min-width:180px">Pencapaian</th><th class="right">Skor</th><th>Review</th></tr></thead>
            <tbody>
            @foreach ($report->items->sortBy(fn ($i) => [$i->kpi->sort, $i->part->sort])->groupBy('kpi_id') as $kpiId => $items)
                @php $k = $items->first()->kpi; $a = $achievements[$kpiId] ?? 0; @endphp
                <tr>
                    <td><b>{{ $k->name }}</b></td>
                    <td class="right">{{ Scoring::fmt($k->weight) }}%</td>
                    <td class="small">@foreach ($items as $i){{ $items->count() > 1 ? $i->part->label . ': ' : '' }}{{ $i->part->direction === 'lower' ? 'maks ' : '' }}{{ Scoring::fmt($i->target) }} {{ $i->part->unit }}<br>@endforeach</td>
                    <td class="small">@foreach ($items as $i){{ Scoring::fmt($i->actual) }}<br>@endforeach</td>
                    <td>@include('partials.bar', ['value' => $a])</td>
                    <td class="right">{{ Scoring::fmt($k->weight * $a / 100, 1) }}</td>
                    <td>@include('partials.status', ['status' => $items->first()->status])</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr><td>Total</td><td class="right">{{ Scoring::fmt($score['weight']) }}%</td><td colspan="3">{{ Scoring::fmt($score['earned'], 1) }} ÷ {{ Scoring::fmt($score['weight']) }}</td><td class="right">{{ Scoring::fmt($score['score']) }}%</td><td>@include('partials.grade', ['score' => $score['score']])</td></tr></tfoot>
        </table>
        </div>
    @endif
</div>
@endsection

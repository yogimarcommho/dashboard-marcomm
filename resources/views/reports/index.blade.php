@extends('layouts.app')
@section('title', 'Input Laporan')
@php use App\Services\Scoring; @endphp
@section('content')
<div class="page-head"><div><h1>Input Laporan {{ $year }}</h1><p>Laporan bulan lalu disubmit paling lambat tanggal {{ \App\Models\Setting::get('submit_day') }}, direview tanggal {{ \App\Models\Setting::get('review_day') }}.</p></div>
    <a class="btn primary" href="{{ route('reports.edit', $current) }}">Isi laporan {{ Scoring::MONTHS[$current] }}</a></div>
<div class="card">
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Bulan</th><th>Status</th><th class="right">Skor</th><th>Nilai</th><th>Disubmit</th><th></th></tr></thead>
        <tbody>
        @foreach (Scoring::MONTHS as $m => $n)
            @php $r = $reports[$m] ?? null; @endphp
            <tr>
                <td><b>{{ $n }}</b></td>
                <td>@include('partials.status', ['status' => $r->status ?? 'none'])</td>
                <td class="right">{{ $r && $r->score !== null && $r->status !== 'draft' ? Scoring::fmt($r->score) . '%' : '–' }}</td>
                <td>@include('partials.grade', ['score' => $r && $r->status !== 'draft' ? $r->score : null])</td>
                <td class="small muted">{{ $r?->submitted_at?->format('d/m/Y H:i') ?? '–' }}</td>
                <td class="right"><a href="{{ route('reports.edit', $m) }}">{{ $r && !$r->isEditable() ? 'Lihat' : ($r ? 'Lanjutkan' : 'Isi') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection

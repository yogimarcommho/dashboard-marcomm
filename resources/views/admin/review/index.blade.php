@extends('layouts.app')
@section('title', 'Review Laporan')
@php use App\Services\Scoring; @endphp
@section('content')
<div class="page-head"><div><h1>Review Laporan</h1><p>Review setiap tanggal {{ \App\Models\Setting::get('review_day') }}. Approve atau kembalikan untuk revisi per KPI.</p></div></div>
<div class="tabs">
    @foreach (['submitted' => 'Menunggu review', 'revision' => 'Perlu revisi', 'approved' => 'Approved', 'semua' => 'Semua'] as $k => $label)
        <a href="{{ route('admin.review.index', ['status' => $k]) }}" class="{{ $status === $k ? 'active' : '' }}">{{ $label }}@if ($k !== 'semua') ({{ $counts[$k] ?? 0 }})@endif</a>
    @endforeach
</div>
<div class="card">
    @if ($reports->isEmpty())
        <p class="muted">Tidak ada laporan di kategori ini.</p>
    @else
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Anggota</th><th>Bulan</th><th>Disubmit</th><th class="right">Skor</th><th>Nilai</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($reports as $r)
            <tr>
                <td><b>{{ $r->user->name }}</b></td>
                <td>{{ Scoring::MONTHS[$r->month] }} {{ $r->year }}</td>
                <td class="small muted">{{ $r->submitted_at?->format('d/m/Y H:i') ?? '–' }}</td>
                <td class="right">{{ Scoring::fmt($r->score) }}%</td>
                <td>@include('partials.grade', ['score' => $r->score])</td>
                <td>@include('partials.status', ['status' => $r->status])</td>
                <td class="right"><a href="{{ route('admin.review.show', $r) }}">{{ $r->status === 'submitted' ? 'Review' : 'Lihat' }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>
@endsection

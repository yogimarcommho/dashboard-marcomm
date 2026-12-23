@extends('layouts.app')
@section('title', 'Penilaian Akhir Tahun')
@php use App\Services\Scoring; $c = fn ($v) => $v === null ? '–' : Scoring::fmt($v) . '%'; @endphp
@section('content')
<div class="page-head"><div><h1>Penilaian Akhir Tahun {{ $year }}</h1><p>Nilai sistem = rata-rata 4 kuartal. Anda bisa menetapkan nilai akhir berbeda dengan catatan. Setelah final, staf bisa melihat dan mengunduh PDF-nya.</p></div></div>
<div class="card">
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Anggota</th><th class="right">Q1</th><th class="right">Q2</th><th class="right">Q3</th><th class="right">Q4</th><th class="right">Tahunan</th><th>Nilai sistem</th><th>Nilai akhir</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            @php $a = $r['appraisal']; @endphp
            <tr>
                <td><b>{{ $r['user']->name }}</b><div class="small muted">{{ $r['user']->position }}</div></td>
                @foreach ([1, 2, 3, 4] as $q)<td class="right">{{ $c($r['periods']['q'][$q]) }}</td>@endforeach
                <td class="right"><b>{{ $c($r['periods']['year']) }}</b></td>
                <td>@include('partials.grade', ['score' => $r['periods']['year']])</td>
                <td>@if ($a && $a->final_grade)<span class="chip dark">Nilai {{ $a->final_grade }}</span>@else<span class="muted">sama dengan sistem</span>@endif</td>
                <td><span class="chip {{ $a && $a->isFinal() ? 'ok' : ($a ? 'warn' : 'gray') }}">{{ $a && $a->isFinal() ? 'Final' : ($a ? 'Draft' : 'Belum dinilai') }}</span></td>
                <td class="right nowrap"><a href="{{ route('admin.appraisal.show', $r['user']) }}">Buka</a> · <a href="{{ route('appraisal.pdf', $r['user']) }}">PDF</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection

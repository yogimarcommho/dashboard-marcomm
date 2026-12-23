@extends('layouts.app')
@section('title', 'Review ' . $report->user->name)
@php
    use App\Services\Scoring;
    $evByKpi = $report->evidences->groupBy('kpi_id');
@endphp
@section('content')
<div class="page-head">
    <div><h1>Review · {{ $report->user->name }} · {{ Scoring::MONTHS[$report->month] }} {{ $report->year }}</h1>
        <p>{{ $report->user->position }} · disubmit {{ $report->submitted_at?->format('d/m/Y H:i') ?? '–' }}</p></div>
    <div class="actions">@include('partials.status', ['status' => $report->status]) <span>Skor: <b style="font-size:20px">{{ Scoring::fmt($score['score']) }}%</b></span> @include('partials.grade', ['score' => $score['score']])</div>
</div>

<form method="POST" action="{{ route('admin.review.update', $report) }}" style="display:flex;flex-direction:column;gap:14px">
    @csrf
    @foreach ($groups as $kpiId => $items)
        @php $k = $items->first()->kpi; $st = $items->first()->status; @endphp
        <section class="kpi-block {{ $st === 'revision' ? 'revision' : '' }}">
            <div class="kpi-title">
                <div><b>{{ $loop->iteration }}. {{ $k->name }}</b> <span class="muted">· bobot {{ Scoring::fmt($k->weight) }}%</span><div class="small muted">Target: {{ $k->target_text }}</div></div>
                <div style="min-width:200px">@include('partials.bar', ['value' => $achievements[$kpiId] ?? 0])</div>
            </div>
            <div class="table-wrap">
            <table class="t">
                <thead><tr><th>Ukuran</th><th>Target</th><th>Realisasi</th><th>Keterangan staf</th></tr></thead>
                <tbody>
                @foreach ($items as $i)
                    <tr><td>{{ $i->part->label }}</td><td class="nowrap">{{ $i->part->direction === 'lower' ? 'maks ' : '' }}{{ Scoring::fmt($i->target) }} {{ $i->part->unit }}</td><td><b>{{ Scoring::fmt($i->actual) }}</b></td><td class="small">{{ $i->note ?: '–' }}</td></tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <div class="evid">
                <span class="muted">Bukti:</span>
                @if ($items->first()->evidence_link)
                    @php $link = $items->first()->evidence_link; $safe = preg_match('#^https?://#i', $link); @endphp
                    @if ($safe)<a href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($link, 60) }}</a>@else<span>{{ $link }}</span>@endif
                @endif
                @forelse ($evByKpi[$kpiId] ?? [] as $ev)
                    <span class="chip gray"><a href="{{ route('evidence.show', $ev) }}">{{ $ev->original_name }}</a></span>
                @empty
                    @if (!$items->first()->evidence_link)<span class="small muted">tidak ada bukti</span>@endif
                @endforelse
            </div>
            <div class="form-row" style="grid-template-columns:220px 1fr">
                <label class="f">Keputusan
                    <select name="decision[{{ $kpiId }}]">
                        <option value="approved" @selected($st !== 'revision')>Approve</option>
                        <option value="revision" @selected($st === 'revision')>Minta revisi</option>
                    </select>
                </label>
                <label class="f">Catatan untuk staf (wajib diisi jika minta revisi)
                    <input type="text" name="note[{{ $kpiId }}]" value="{{ $items->first()->review_note }}"></label>
            </div>
        </section>
    @endforeach

    <div class="card">
        <label class="f">Catatan umum (opsional)<textarea name="review_note" rows="2">{{ $report->review_note }}</textarea></label>
        <div class="actions" style="margin-top:12px">
            <a class="btn" href="{{ route('admin.review.index') }}">Kembali</a>
            <button class="btn" type="submit">Simpan keputusan per KPI</button>
            <button class="btn primary" type="submit" name="approve_all" value="1" onclick="return confirm('Approve semua KPI di laporan ini?')">Approve semua</button>
        </div>
    </div>
</form>
@endsection

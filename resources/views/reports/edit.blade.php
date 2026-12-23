@extends('layouts.app')
@section('title', 'Laporan ' . \App\Services\Scoring::MONTHS[$month])
@php
    use App\Services\Scoring;
    $editable = $report->isEditable();
    $evByKpi = $report->evidences->groupBy('kpi_id');
@endphp
@section('content')
<div class="page-head">
    <div><h1>Laporan {{ Scoring::MONTHS[$month] }} {{ $year }}</h1>
        <p>Isi angka realisasi tiap KPI. Desimal boleh pakai koma, misalnya 2,1. Unggah bukti di tiap KPI.</p></div>
    <div class="actions">@include('partials.status', ['status' => $report->status]) <span>Perkiraan skor: <b style="font-size:20px">{{ Scoring::fmt($score['score']) }}%</b></span></div>
</div>

@if ($report->status === 'revision')
    <div class="alert warn"><b>Perlu revisi.</b> Perbaiki KPI yang ditandai merah, lalu submit ulang.@if ($report->review_note) Catatan reviewer: {{ $report->review_note }}@endif</div>
@elseif (!$editable)
    <div class="alert ok">Laporan sudah disubmit {{ $report->submitted_at?->format('d/m/Y H:i') }} dan tidak bisa diubah lagi kecuali dikembalikan untuk revisi.</div>
@endif

@if ($groups->isEmpty())
    <div class="card"><p class="muted">Tidak ada KPI yang dinilai bulan ini.</p></div>
@endif

<form method="POST" action="{{ route('reports.update', $month) }}" id="report-form" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px">
    @csrf
    @foreach ($groups as $kpiId => $items)
        @php
            $k = $items->first()->kpi;
            $rev = $items->contains(fn ($i) => $i->status === 'revision');
            $locked = !$editable || ($report->status === 'revision' && $items->every(fn ($i) => $i->status === 'approved'));
        @endphp
        <section class="kpi-block {{ $rev ? 'revision' : '' }}">
            <div class="kpi-title">
                <div><b>{{ $loop->iteration }}. {{ $k->name }}</b> <span class="muted">· bobot {{ Scoring::fmt($k->weight) }}%</span>
                    <div class="small muted">Target: {{ $k->target_text }}{{ $k->measure_text ? ' · Cara ukur: ' . $k->measure_text : '' }}</div></div>
                <div style="min-width:200px">@include('partials.bar', ['value' => $achievements[$kpiId] ?? 0])</div>
            </div>
            @if ($rev && $items->first()->review_note)<div class="alert error small">Catatan reviewer: {{ $items->first()->review_note }}</div>@endif
            <div class="table-wrap">
            <table class="t">
                <thead><tr><th style="width:34%">Ukuran</th><th style="width:16%">Target</th><th style="width:18%">Realisasi</th><th>Keterangan</th></tr></thead>
                <tbody>
                @foreach ($items as $i)
                    <tr>
                        <td>{{ $i->part->label }}@if ($i->part->auto_source)<div class="small" style="color:#1D4F91">otomatis dari Meja Kerja</div>@endif</td>
                        <td class="nowrap">{{ $i->part->direction === 'lower' ? 'maks ' : '' }}{{ Scoring::fmt($i->target) }} {{ $i->part->unit }}</td>
                        <td><input type="text" inputmode="decimal" name="items[{{ $i->id }}][actual]" value="{{ $i->actual === null ? '' : str_replace('.', ',', rtrim(rtrim(number_format($i->actual, 2, '.', ''), '0'), '.')) }}" aria-label="Realisasi {{ $i->part->label }}" @readonly($locked)></td>
                        <td><input type="text" name="items[{{ $i->id }}][note]" value="{{ $i->note }}" placeholder="Opsional" aria-label="Keterangan {{ $i->part->label }}" @readonly($locked)></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <div class="form-row">
                <label class="f" style="grid-column:1/-1">Link bukti (opsional, misalnya link Google Drive atau postingan)
                    <input type="text" name="items[{{ $items->first()->id }}][evidence_link]" value="{{ $items->first()->evidence_link }}" @readonly($locked)></label>
            </div>
            <div class="evid">
                <span class="muted">Bukti terunggah:</span>
                @forelse ($evByKpi[$kpiId] ?? [] as $ev)
                    <span class="chip gray"><a href="{{ route('evidence.show', $ev) }}">{{ $ev->original_name }}</a>
                        @if ($editable)<button type="submit" form="del-{{ $ev->id }}" class="btn link small" aria-label="Hapus {{ $ev->original_name }}">✕</button>@endif
                    </span>
                @empty <span class="small muted">belum ada</span>
                @endforelse
                @if ($editable)
                    <label class="btn sm" style="margin-left:auto">Unggah bukti
                        <input type="file" name="files[{{ $kpiId }}][]" multiple style="display:none" onchange="if(this.files.length){document.getElementById('save-btn').click()}">
                    </label>
                @endif
            </div>
        </section>
    @endforeach

    @if ($editable && $groups->isNotEmpty())
        <div class="actions">
            <span class="small muted">Unggah bukti otomatis ikut menyimpan draft. Maks 10 MB per file.</span>
            @if ($report->items->contains(fn ($i) => $i->part->auto_source))
                <button class="btn" type="submit" name="action" value="autofill" title="Timpa angka bertanda otomatis dengan hitungan terbaru dari Meja Kerja">Muat ulang angka otomatis</button>
            @endif
            <button class="btn" type="submit" name="action" value="save" id="save-btn">Simpan draft</button>
            <button class="btn primary" type="submit" name="action" value="submit" onclick="return confirm('Submit laporan ke reviewer? Setelah disubmit, laporan tidak bisa diubah kecuali dikembalikan untuk revisi.')">Submit ke reviewer</button>
        </div>
    @endif
</form>

@if ($editable)
    @foreach ($report->evidences as $ev)
        <form id="del-{{ $ev->id }}" method="POST" action="{{ route('evidence.destroy', $ev) }}" style="display:none" onsubmit="return confirm('Hapus bukti ini?')">@csrf @method('DELETE')</form>
    @endforeach
@endif
@endsection

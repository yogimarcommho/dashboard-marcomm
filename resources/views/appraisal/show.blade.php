@extends('layouts.app')
@section('title', 'Penilaian ' . $user->name)
@php
    use App\Services\Scoring;
    use App\Models\Appraisal;
    $p = $d['periods'];
    $sysGrade = $p['year'] === null ? null : Scoring::grade($p['year']);
    $final = $a->isFinal();
    $maxQ = max(120, ...array_map(fn ($v) => $v ?? 0, $p['q']));
@endphp
@section('content')
<div class="page-head">
    <div style="display:flex;align-items:center;gap:14px">
        <div class="avatar" style="width:46px;height:46px;font-size:16px;background:{{ $user->color }}">{{ $user->initials() }}</div>
        <div><h1>Penilaian {{ $year }} · {{ $user->name }}</h1><p>{{ $user->position }}</p></div>
    </div>
    <div class="actions">
        <select onchange="window.location='{{ url('/admin/penilaian') }}/'+this.value" aria-label="Pilih anggota" style="width:auto">@foreach ($staff as $s)<option value="{{ $s->id }}" @selected($s->id === $user->id)>{{ $s->name }}</option>@endforeach</select>
        <a class="btn" href="{{ route('appraisal.pdf', $user) }}">Unduh PDF</a>
    </div>
</div>

<div class="grid g4">
    <div class="card stat"><div class="label">Nilai tahunan (sistem)</div><div class="value">{{ $p['year'] === null ? '–' : Scoring::fmt($p['year']) . '%' }}</div><div class="note">@include('partials.grade', ['score' => $p['year']]) rata-rata 4 kuartal</div></div>
    <div class="card stat"><div class="label">Nilai akhir</div><div class="big-grade" style="margin-top:6px">{{ $a->grade() ?? '–' }}</div><div class="note">{{ $a->final_grade ? 'ditetapkan penilai' : 'mengikuti sistem' }} · <span class="chip {{ $final ? 'ok' : 'warn' }}">{{ $final ? 'Final' : 'Draft' }}</span></div></div>
    <div class="card stat"><div class="label">Laporan disubmit tepat waktu</div><div class="value">{{ $d['submittedOnTime'] }} / {{ $d['reportCount'] }}</div><div class="note">batas tanggal {{ \App\Models\Setting::get('submit_day') }} tiap bulan</div></div>
    <div class="card stat"><div class="label">Tugas dari Marcomm tepat waktu</div><div class="value">{{ $d['delegated']['onTime'] }} / {{ $d['delegated']['total'] }}</div>
        <div class="note">@if ($d['jobs']['total']) Job SLA tepat: {{ $d['jobs']['onTime'] }}/{{ $d['jobs']['total'] }} · @endif{{ $d['personal'] }} tugas di luar KPI dicatat</div></div>
</div>

<div class="grid g2">
    <div class="card">
        <div class="card-head"><div><h2>Skor per kuartal</h2><p>Garis = 100% (batas nilai A)</p></div></div>
        <div class="qbars">
            <div style="position:absolute;left:0;right:0;bottom:{{ 100 / $maxQ * 100 }}%;border-top:2px dashed #9AA1AC"></div>
            @foreach ($p['q'] as $q => $v)
                @php $t = Scoring::gradeTone($v); $col = ['ok' => '#2E8B4A', 'info' => '#1F5FAE', 'warn' => '#D98A00', 'bad' => '#C8001A', 'gray' => '#D5D9E0'][$t]; @endphp
                <div class="qbar"><b>{{ $v === null ? '–' : Scoring::fmt($v) }}</b><div class="col" style="height:{{ $v === null ? 2 : max(4, $v / $maxQ * 100) }}%;background:{{ $col }}"></div></div>
            @endforeach
        </div>
        <div class="qlabels">@foreach ([1, 2, 3, 4] as $q)<span>Q{{ $q }} · @include('partials.grade', ['score' => $p['q'][$q]])</span>@endforeach</div>
        <p class="small muted" style="margin-top:10px">Semester 1: {{ $p['s'][1] === null ? '–' : Scoring::fmt($p['s'][1]) . '%' }} · Semester 2: {{ $p['s'][2] === null ? '–' : Scoring::fmt($p['s'][2]) . '%' }}</p>
    </div>
    <div class="card">
        <div class="card-head"><div><h2>Tren bulanan</h2></div></div>
        @include('partials.trend', ['values' => $d['monthly'], 'color' => $user->color])
    </div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Peta pencapaian KPI × bulan</h2></div></div>
    @include('appraisal._heat', ['rows' => $d['heat']])
</div>

<form method="POST" action="{{ route('admin.appraisal.update', $user) }}" class="card" style="display:flex;flex-direction:column;gap:14px">
    @csrf
    <div class="card-head" style="margin:0"><div><h2>Keputusan penilai</h2><p>{{ $final ? 'Sudah final pada ' . $a->finalized_at->translatedFormat('j F Y H:i') . '. Klik "Buka lagi" untuk mengubah.' : 'Simpan sebagai draft dulu, lalu tetapkan final. Setelah final, ' . $user->name . ' bisa melihat dan mengunduh PDF-nya.' }}</p></div></div>
    <div class="form-row">
        <label class="f">Nilai akhir
            <select name="final_grade" @disabled($final)>
                <option value="">Ikuti sistem{{ $sysGrade ? ' (' . $sysGrade . ')' : '' }}</option>
                @foreach (array_keys(Scoring::gradeScale()) as $g)<option value="{{ $g }}" @selected(old('final_grade', $a->final_grade) === $g)>{{ $g }}</option>@endforeach
            </select>
        </label>
        <label class="f" style="grid-column:span 2">Rekomendasi
            <select name="recommendation" @disabled($final)>
                <option value="">Pilih rekomendasi</option>
                @foreach (Appraisal::RECOMMENDATIONS as $r)<option @selected(old('recommendation', $a->recommendation) === $r)>{{ $r }}</option>@endforeach
            </select>
        </label>
    </div>
    <label class="f">Kekuatan
        <textarea name="strengths" rows="3" @readonly($final) placeholder="{{ $suggest['strengths'] }}">{{ old('strengths', $a->strengths ?? $suggest['strengths']) }}</textarea></label>
    <label class="f">Area perbaikan
        <textarea name="improvements" rows="3" @readonly($final) placeholder="{{ $suggest['improvements'] }}">{{ old('improvements', $a->improvements ?? $suggest['improvements']) }}</textarea></label>
    <label class="f">Catatan penilai (alasan jika nilai akhir berbeda dari sistem)
        <textarea name="notes" rows="3" @readonly($final)>{{ old('notes', $a->notes) }}</textarea></label>
    <div class="actions">
        @if ($final)
            <button class="btn" type="submit" name="action" value="reopen" onclick="return confirm('Buka lagi penilaian ini? Staf tidak akan bisa melihatnya sampai ditetapkan final lagi.')">Buka lagi</button>
        @else
            <button class="btn" type="submit" name="action" value="save">Simpan draft</button>
            <button class="btn primary" type="submit" name="action" value="final" onclick="return confirm('Tetapkan penilaian {{ $user->name }} sebagai final?')">Tetapkan final</button>
        @endif
    </div>
</form>
@endsection

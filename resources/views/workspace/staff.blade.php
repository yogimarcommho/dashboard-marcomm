@extends('layouts.app')
@section('title', 'Meja Kerja ' . $user->name)
@php
    use App\Services\Scoring;
    use App\Models\DesignJob;
    $today = $open->filter(fn ($t) => $t->due_date && $t->due_date->lte(today()))->count();
    $late = $open->filter->isOverdue()->count();
    $fromBoss = $open->where('kind', 'delegasi')->count();
@endphp
@section('content')
<div class="page-head">
    <div><h1>Meja Kerja {{ $user->name }}</h1><p>{{ now()->translatedFormat('l, j F Y') }} · {{ $user->position }}{{ $readonly ? ' · tampilan admin (lihat saja)' : '' }}</p></div>
    @if ($report)<div>Laporan {{ Scoring::MONTHS[$report->month] }}: @include('partials.status', ['status' => $report->status])</div>@endif
</div>

<div class="grid g4">
    <div class="card stat"><div class="label">Tugas jatuh tempo hari ini</div><div class="value" style="color:{{ $today ? '#C8001A' : 'inherit' }}">{{ $today }}</div><div class="note">termasuk yang terlambat</div></div>
    <div class="card stat"><div class="label">Terlambat</div><div class="value">{{ $late }}</div><div class="note">lewat tenggat, belum selesai</div></div>
    <div class="card stat"><div class="label">Dari Marcomm</div><div class="value">{{ $fromBoss }}</div><div class="note">tugas delegasi terbuka</div></div>
    <div class="card stat"><div class="label">Tugas terbuka</div><div class="value">{{ $open->count() }}</div><div class="note">semua jenis</div></div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Tugas</h2><p>Tugas KPI otomatis, tugas dari Marcomm, dan tugas yang ditambahkan sendiri. Urut tenggat terdekat.</p></div></div>
    @unless ($readonly)
    <form method="POST" action="{{ route('tasks.store') }}" class="quick">
        @csrf
        <input type="text" name="title" placeholder="+ Tambah tugas sendiri, misalnya pekerjaan di luar KPI" required aria-label="Tugas baru">
        <input type="date" name="due_date" aria-label="Tenggat">
        <select name="kpi_id" aria-label="Terkait KPI" style="flex:1 1 180px"><option value="">Di luar KPI</option>@foreach ($kpis as $k)<option value="{{ $k->id }}">{{ $k->name }}</option>@endforeach</select>
        <button class="btn dark" type="submit">Tambah</button>
    </form>
    @endunless
    @forelse ($open as $task)
        @include('partials.task', ['task' => $task])
    @empty
        <p class="muted" style="padding:10px 0">Tidak ada tugas terbuka. 🎉</p>
    @endforelse
    @if ($done->isNotEmpty())
        <details style="margin-top:8px"><summary class="small muted">Baru selesai ({{ $done->count() }})</summary>
            @foreach ($done as $task) @include('partials.task', ['task' => $task]) @endforeach
        </details>
    @endif
</div>

@if ($user->workspace === 'bowo')
<div class="card">
    <div class="card-head"><div><h2>Job SLA berjalan</h2><p>Start = brief dari Marcomm 🔒 · selesai = foto implementasi diunggah · hari kerja Senin–Sabtu tanpa tanggal merah</p></div><a href="{{ route('jobs.index') }}">Semua job →</a></div>
    @include('workspace._jobs', ['jobs' => $jobs, 'readonly' => $readonly])
</div>
@endif

@if ($stock)
<div class="card">
    <div class="card-head"><div><h2>Stok souvenir</h2><p>Unggah file stok setiap Senin. Tugas restock/reorder dibuat otomatis.</p></div><a class="btn primary" href="{{ route('stock.index') }}">Buka stok souvenir</a></div>
    @if ($stock['pending'])<div class="alert warn" style="margin-bottom:10px">Ada pratinjau upload yang belum disimpan: <a href="{{ route('stock.index') }}">lanjutkan</a>.</div>@endif
    @if ($stock['latest'])
        <p>Upload terakhir: <b>{{ $stock['latest']->saved_at->translatedFormat('l, j F Y H:i') }}</b> ({{ $stock['latest']->filename }})</p>
        <div class="actions" style="justify-content:flex-start;margin-top:8px">
            <span class="chip bad">Restock: {{ $stock['summary']['restock'] ?? 0 }}</span>
            <span class="chip warn">Reorder: {{ $stock['summary']['reorder'] ?? 0 }}</span>
            <span class="chip ok">Aman: {{ $stock['summary']['aman'] ?? 0 }}</span>
            <span class="chip gray">Seasonal: {{ $stock['summary']['seasonal'] ?? 0 }}</span>
            @if (($stock['summary']['tanpa_standar'] ?? 0) > 0)<span class="chip purple">Menunggu stok standar: {{ $stock['summary']['tanpa_standar'] }}</span>@endif
        </div>
    @else
        <p class="muted">Belum ada upload stok.</p>
    @endif
</div>
@endif

@foreach ($types as $key => $cfg)
<div class="card">
    <div class="card-head"><div><h2>{{ $cfg['label'] }}</h2><p>45 hari terakhir</p></div></div>
    @unless ($readonly)
    <form method="POST" action="{{ route('logs.store', $key) }}" class="form-row" style="align-items:end;margin-bottom:12px">
        @csrf
        <label class="f">Tanggal<input type="date" name="date" value="{{ today()->toDateString() }}" required></label>
        <label class="f">{{ $cfg['title'] }}<input type="text" name="title" required></label>
        @foreach ($cfg['fields'] as $fk => $f)
            <label class="f">{{ $f[0] }}
                @if ($f[1] === 'select')
                    <select name="data[{{ $fk }}]"><option value="">–</option>@foreach ($f[2] as $o)<option>{{ $o }}</option>@endforeach</select>
                @else
                    <input type="{{ $f[1] === 'number' ? 'number' : ($f[1] === 'date' ? 'date' : 'text') }}" name="data[{{ $fk }}]" @if ($f[1] === 'number') min="0" step="any" @endif>
                @endif
            </label>
        @endforeach
        <button class="btn primary" type="submit">Simpan</button>
    </form>
    @endunless
    @if ($logs[$key]->isEmpty())
        <p class="small muted">Belum ada catatan.</p>
    @else
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Tanggal</th><th>{{ $cfg['title'] }}</th>@foreach ($cfg['fields'] as $f)<th>{{ $f[0] }}</th>@endforeach @unless ($readonly)<th></th>@endunless</tr></thead>
        <tbody>
        @foreach ($logs[$key] as $e)
            <tr>
                <td class="nowrap">{{ $e->date->format('d/m') }}</td>
                <td>{{ $e->title }}</td>
                @foreach ($cfg['fields'] as $fk => $f)
                    <td>
                        @if ($f[1] === 'select' && !$readonly)
                            <form method="POST" action="{{ route('logs.update', $e) }}" class="inline-form">@csrf @method('PUT')
                                <input type="hidden" name="field" value="{{ $fk }}">
                                <select name="value" onchange="this.form.submit()" aria-label="{{ $f[0] }}" style="height:32px;min-width:100px"><option value="">–</option>@foreach ($f[2] as $o)<option @selected($e->field($fk) === $o)>{{ $o }}</option>@endforeach</select>
                            </form>
                        @elseif ($f[1] === 'url' && $e->field($fk) && preg_match('#^https?://#i', $e->field($fk)))
                            <a href="{{ $e->field($fk) }}" target="_blank" rel="noopener noreferrer">buka</a>
                        @elseif ($f[1] === 'number' && $e->field($fk) !== null)
                            {{ Scoring::fmt((float) $e->field($fk)) }}
                        @elseif ($f[1] === 'date' && $e->field($fk))
                            {{ \Carbon\Carbon::parse($e->field($fk))->format('d/m') }}
                        @else
                            {{ $e->field($fk) ?? '–' }}
                        @endif
                    </td>
                @endforeach
                @unless ($readonly)
                <td class="right"><form method="POST" action="{{ route('logs.destroy', $e) }}" onsubmit="return confirm('Hapus catatan ini?')">@csrf @method('DELETE')<button class="btn link" type="submit">Hapus</button></form></td>
                @endunless
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>
@endforeach

@if ($auto)
<div class="card">
    <div class="card-head"><div><h2>Otomatis masuk laporan {{ Scoring::MONTHS[$month] }}</h2><p>Angka ini mengisi Input Laporan secara otomatis. Tetap bisa diubah sebelum submit.</p></div></div>
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>KPI</th><th>Ukuran</th><th>Target</th><th>Sejauh ini</th></tr></thead>
        <tbody>
        @foreach ($auto as $a)
            <tr><td>{{ $a['kpi']->name }}</td><td>{{ $a['part']->label }}</td><td>{{ Scoring::fmt($a['target']) }} {{ $a['part']->unit }}</td>
                <td><b>{{ $a['value'] === null ? 'belum ada data' : Scoring::fmt($a['value']) . ' ' . $a['part']->unit }}</b></td></tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif
@endsection

@extends('layouts.app')
@section('title', 'Stok Souvenir')
@php
    use App\Models\Souvenir;
    $isAdmin = auth()->user()->isAdmin();
    $chip = ['baru' => ['Item baru · atur dulu', 'warn'], 'restock' => ['Restock ≤ 30%', 'bad'], 'reorder' => ['Reorder ≤ 40%', 'warn'], 'tanpa_standar' => ['Menunggu stok standar', 'purple'], 'aman' => ['Aman', 'ok'], 'seasonal' => ['Seasonal · dipantau', 'gray'], 'arsip' => ['Arsip (muncul lagi)', 'gray']];
@endphp
@section('content')
<div class="page-head"><div><h1>Stok Souvenir</h1><p>Unggah file stok dari sistem setiap Senin. Kolom: <b>Cabang · Kode Items · Nama Items · Kategori · Stok Items</b>. Stok gudang pusat ditulis dengan cabang "Gudang HO".</p></div></div>

@unless ($isAdmin && !$preview)
@if (!$preview)
<form method="POST" action="{{ route('stock.upload') }}" enctype="multipart/form-data" class="card">
    @csrf
    <div class="drop">
        <div><b>Unggah file stok minggu ini</b><div class="small muted">.xlsx, .xls, atau .csv · maks 5 MB · baris judul boleh di baris 1–10</div></div>
        <input type="file" name="file" accept=".xlsx,.xls,.csv" required style="max-width:320px">
        <button class="btn primary" type="submit">Baca file</button>
    </div>
</form>
@endif
@endunless

@if ($preview)
<div class="card">
    <div class="card-head"><div><h2>Pratinjau: {{ $preview->filename }}</h2><p>{{ $preview->rows->count() }} baris terbaca. Belum tersimpan.</p></div></div>
    <form method="POST" action="{{ route('stock.confirm', $preview) }}" style="display:flex;flex-direction:column;gap:12px">
        @csrf
        @if ($newCodes->isNotEmpty())
            <div class="alert warn"><b>{{ $newCodes->count() }} item baru</b> belum ada di Daftar Souvenir. Tentukan jenisnya. Item rutin baru perlu stok standar dari Marcomm sebelum status restock bisa dihitung.
                <div class="table-wrap" style="margin-top:8px"><table class="t" style="background:#fff">
                    <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Jenis</th></tr></thead><tbody>
                    @foreach ($newCodes as $r)
                        <tr><td>{{ $r->code }}</td><td>{{ $r->name }}</td><td>{{ $r->category ?: '–' }}</td>
                            <td><select name="types[{{ $r->code }}]" style="width:auto"><option value="rutin">Rutin (selalu restock)</option><option value="seasonal">Seasonal (habiskan stok)</option></select></td></tr>
                    @endforeach
                    </tbody></table></div>
            </div>
        @endif
        @if ($missing->isNotEmpty())
            <div class="alert warn">{{ $missing->count() }} item seasonal tidak ada lagi di file dan akan diarsipkan (dianggap habis): {{ $missing->pluck('name')->implode(', ') }}.</div>
        @endif
        <div class="table-wrap" style="max-height:520px;overflow-y:auto">
        <table class="t">
            <thead><tr><th>Cabang</th><th>Kode</th><th>Nama</th><th>Kategori</th><th class="right">Stok</th><th class="right">Standar</th><th class="right">%</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($previewAnalysis as $a)
                <tr><td>{{ $a['row']->branch }}</td><td>{{ $a['row']->code }}</td><td>{{ $a['row']->name }}</td><td>{{ $a['row']->category ?: '–' }}</td>
                    <td class="right">{{ number_format($a['row']->qty, 0, ',', '.') }}</td><td class="right">{{ $a['standard'] ?? '–' }}</td><td class="right">{{ $a['pct'] === null ? '–' : $a['pct'] . '%' }}</td>
                    <td><span class="chip {{ $chip[$a['status']][1] }}">{{ $chip[$a['status']][0] }}</span></td></tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <div class="actions">
            <button class="btn" type="submit" form="cancel-upload">Batalkan</button>
            <button class="btn primary" type="submit">Simpan stok</button>
        </div>
    </form>
    <form id="cancel-upload" method="POST" action="{{ route('stock.cancel', $preview) }}">@csrf @method('DELETE')</form>
</div>
@endif

<div class="card">
    <div class="card-head"><div><h2>Stok terakhir</h2><p>@if ($latest) Upload {{ $latest->saved_at->translatedFormat('l, j F Y H:i') }} oleh {{ $latest->user->name }} @else Belum ada upload. @endif</p></div></div>
    @if ($latest)
    @php $sum = collect($analysis)->countBy('status'); @endphp
    <div class="actions" style="justify-content:flex-start;margin-bottom:10px">
        @foreach (['restock', 'reorder', 'tanpa_standar', 'aman', 'seasonal'] as $k)@if (($sum[$k] ?? 0) > 0)<span class="chip {{ $chip[$k][1] }}">{{ $chip[$k][0] }}: {{ $sum[$k] }}</span>@endif @endforeach
    </div>
    <div class="table-wrap" style="max-height:480px;overflow-y:auto">
    <table class="t">
        <thead><tr><th>Cabang</th><th>Kode</th><th>Nama</th><th class="right">Stok</th><th class="right">Standar</th><th class="right">%</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($analysis as $a)
            <tr><td>{{ $a['row']->branch }}</td><td>{{ $a['row']->code }}</td><td>{{ $a['row']->name }}</td><td class="right">{{ number_format($a['row']->qty, 0, ',', '.') }}</td>
                <td class="right">{{ $a['standard'] ?? '–' }}</td><td class="right">{{ $a['pct'] === null ? '–' : $a['pct'] . '%' }}</td><td><span class="chip {{ $chip[$a['status']][1] }}">{{ $chip[$a['status']][0] }}</span></td></tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>

<div class="card">
    <div class="card-head"><div><h2>Daftar Souvenir</h2><p>Stok standar ditetapkan Marcomm dan tidak ikut naik-turun dengan stok aktual. Hanya item <b>rutin</b> yang dihitung di KPI restock & reorder. Perubahan jenis berlaku mulai tanggal disetujui.</p></div></div>
    @if ($souvenirs->isEmpty())
        <p class="muted">Daftar terisi otomatis saat upload pertama.</p>
    @else
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Kode · Nama</th><th>Kategori</th><th>Jenis</th><th>Standar per cabang</th><th>Standar gudang</th><th>{{ $isAdmin ? 'Ubah' : 'Ajukan perubahan jenis' }}</th></tr></thead>
        <tbody>
        @foreach ($souvenirs as $s)
            <tr id="souvenir-{{ $s->id }}">
                <td><b>{{ $s->code }}</b> · {{ $s->name }}</td>
                <td>{{ $s->category ?: '–' }}</td>
                <td><span class="chip {{ $s->type === 'rutin' ? 'info' : 'gray' }}">{{ Souvenir::TYPES[$s->type] }}</span>@if (in_array($s->id, $pendingChanges))<div class="small" style="color:#8A5300">menunggu persetujuan</div>@endif</td>
                <td>{{ $s->branch_standard ?? '–' }}@foreach ($s->standards as $o)<div class="small muted">{{ $o->branch }}: {{ $o->standard }}</div>@endforeach</td>
                <td>{{ $s->global_standard ?? '–' }}</td>
                <td>
                    @if ($isAdmin)
                        <details><summary class="small" style="color:#C8001A;text-decoration:underline">Ubah</summary>
                            <form method="POST" action="{{ route('admin.souvenir.update', $s) }}" style="display:flex;flex-direction:column;gap:8px;margin-top:8px;min-width:320px">
                                @csrf @method('PUT')
                                <label class="f">Nama<input type="text" name="name" value="{{ $s->name }}" required></label>
                                <div class="form-row">
                                    <label class="f">Kategori<input type="text" name="category" value="{{ $s->category }}"></label>
                                    <label class="f">Jenis<select name="type">@foreach (Souvenir::TYPES as $k => $l)<option value="{{ $k }}" @selected($s->type === $k)>{{ $l }}</option>@endforeach</select></label>
                                    <label class="f">Standar per cabang<input type="number" min="1" name="branch_standard" value="{{ $s->branch_standard }}"></label>
                                    <label class="f">Standar gudang HO<input type="number" min="1" name="global_standard" value="{{ $s->global_standard }}"></label>
                                </div>
                                <div class="small muted">Standar khusus cabang (kosongkan = pakai standar per cabang):</div>
                                <div class="form-row">
                                    @foreach ($branches as $b)
                                        <label class="f">{{ $b }}<input type="number" min="1" name="overrides[{{ $b }}]" value="{{ optional($s->standards->firstWhere('branch', $b))->standard }}"></label>
                                    @endforeach
                                </div>
                                <div class="actions"><button class="btn sm primary" type="submit">Simpan</button></div>
                            </form>
                        </details>
                    @elseif ($s->type !== 'arsip')
                        <form method="POST" action="{{ route('souvenir.request', $s) }}" class="actions" style="justify-content:flex-start;flex-wrap:nowrap">
                            @csrf
                            <input type="hidden" name="to_type" value="{{ $s->type === 'rutin' ? 'seasonal' : 'rutin' }}">
                            <input type="text" name="reason" placeholder="Alasan" required style="width:150px;height:32px">
                            <button class="btn sm" type="submit">Jadikan {{ $s->type === 'rutin' ? 'seasonal' : 'rutin' }}</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>

@if ($uploads->isNotEmpty())
<div class="card">
    <div class="card-head"><h2>Riwayat upload</h2></div>
    <div class="table-wrap"><table class="t"><thead><tr><th>Waktu</th><th>File</th><th>Oleh</th></tr></thead><tbody>
        @foreach ($uploads as $u)<tr><td>{{ $u->saved_at->translatedFormat('D, j M Y H:i') }}</td><td>{{ $u->filename }}</td><td>{{ $u->user->name }}</td></tr>@endforeach
    </tbody></table></div>
</div>
@endif
@endsection

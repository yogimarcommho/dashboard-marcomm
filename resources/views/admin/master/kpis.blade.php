@extends('layouts.app')
@section('title', 'KPI ' . $user->name)
@php use App\Services\Scoring; @endphp
@section('content')
<div class="page-head">
    <div><h1>KPI {{ $user->name }}</h1><p>{{ $user->position }} · perubahan berlaku untuk laporan yang masih draft atau revisi.</p></div>
    <div class="actions"><span>Total bobot aktif: <span class="chip {{ abs($total - 100) < 0.01 ? 'ok' : 'bad' }}">{{ Scoring::fmt($total) }}%{{ abs($total - 100) < 0.01 ? ' ✓' : ' (harus 100%)' }}</span></span>
        <a class="btn" href="{{ route('admin.master') }}">← Master KPI</a></div>
</div>

@foreach ($kpis as $k)
    <details class="card" @if ($errors->any() && old('kpi_id') == $k->id) open @endif>
        <summary style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:center">
            <span><b>{{ $k->sort }}. {{ $k->name }}</b> <span class="muted">· {{ $k->target_text }}</span></span>
            <span class="actions"><span class="chip info">{{ Scoring::fmt($k->weight) }}%</span><span class="chip gray">{{ $k->monthsLabel() }}</span>@unless ($k->is_active)<span class="chip bad">Nonaktif</span>@endunless <span class="small" style="color:#C8001A;text-decoration:underline">Ubah</span></span>
        </summary>
        <form method="POST" action="{{ route('admin.master.kpis.update', $k) }}" style="margin-top:14px;display:flex;flex-direction:column;gap:12px">
            @csrf @method('PUT')
            <input type="hidden" name="kpi_id" value="{{ $k->id }}">
            <div class="form-row">
                <label class="f" style="grid-column:span 2">Nama KPI<input type="text" name="name" value="{{ $k->name }}" required></label>
                <label class="f">Bobot (%)<input type="number" step="0.01" name="weight" value="{{ $k->weight + 0 }}" required></label>
                <label class="f">Urutan<input type="number" name="sort" value="{{ $k->sort }}"></label>
            </div>
            <div class="form-row">
                <label class="f">Keterangan target<input type="text" name="target_text" value="{{ $k->target_text }}"></label>
                <label class="f">Cara ukur<input type="text" name="measure_text" value="{{ $k->measure_text }}"></label>
            </div>
            <div class="f">Dinilai pada bulan
                <div class="months">
                    @foreach (Scoring::MONTHS_SHORT as $m => $n)
                        <label><input type="checkbox" name="months[]" value="{{ $m }}" @checked($k->isAssessedIn($m))> {{ $n }}</label>
                    @endforeach
                </div>
            </div>
            <div class="table-wrap">
            <table class="t">
                <thead><tr><th>Ukuran / sub-target</th><th>Satuan</th><th>Target/bulan</th><th>Arah</th><th>Porsi</th><th>Target khusus</th><th>Hapus</th></tr></thead>
                <tbody>
                @foreach ($k->parts as $p)
                    <tr>
                        <td><input type="text" name="parts[{{ $p->id }}][label]" value="{{ $p->label }}" required></td>
                        <td style="width:90px"><input type="text" name="parts[{{ $p->id }}][unit]" value="{{ $p->unit }}"></td>
                        <td style="width:120px"><input type="number" step="0.01" name="parts[{{ $p->id }}][target]" value="{{ $p->target + 0 }}" required></td>
                        <td style="width:150px"><select name="parts[{{ $p->id }}][direction]"><option value="higher" @selected($p->direction === 'higher')>Makin tinggi makin baik</option><option value="lower" @selected($p->direction === 'lower')>Makin rendah makin baik</option></select></td>
                        <td style="width:90px"><input type="number" step="0.0001" name="parts[{{ $p->id }}][share]" value="{{ $p->share + 0 }}" required></td>
                        <td style="width:140px"><input type="text" name="parts[{{ $p->id }}][target_overrides]" value="{{ $p->target_overrides }}" placeholder="mis. 4-12:9"></td>
                        <td style="width:60px;text-align:center"><input type="checkbox" name="parts[{{ $p->id }}][delete]" value="1" @disabled($k->parts->count() < 2) aria-label="Hapus sub-target"></td>
                    </tr>
                @endforeach
                <tr>
                    <td><input type="text" name="new_part[label]" placeholder="+ Sub-target baru (opsional)"></td>
                    <td><input type="text" name="new_part[unit]"></td>
                    <td><input type="number" step="0.01" name="new_part[target]"></td>
                    <td><select name="new_part[direction]"><option value="higher">Makin tinggi makin baik</option><option value="lower">Makin rendah makin baik</option></select></td>
                    <td><input type="number" step="0.0001" name="new_part[share]" value="1"></td>
                    <td colspan="2"></td>
                </tr>
                </tbody>
            </table>
            </div>
            <p class="small muted">Porsi = bobot relatif antar sub-target (contoh TAG 0,6667 dan PAS 0,3333). Target khusus = target berbeda untuk bulan tertentu, format <code>bulan-bulan:nilai</code>, contoh <code>4-12:9</code> atau <code>7:10;8:12</code>.</p>
            <div class="actions" style="justify-content:space-between">
                <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked($k->is_active)> KPI aktif</label>
                <div class="actions">
                    <button class="btn" type="submit" form="del-kpi-{{ $k->id }}">Hapus KPI</button>
                    <button class="btn primary" type="submit">Simpan KPI</button>
                </div>
            </div>
        </form>
        <form id="del-kpi-{{ $k->id }}" method="POST" action="{{ route('admin.master.kpis.destroy', $k) }}" onsubmit="return confirm('Hapus KPI ini? Jika sudah dipakai di laporan, KPI hanya dinonaktifkan.')">@csrf @method('DELETE')</form>
    </details>
@endforeach

<details class="card">
    <summary><b>+ Tambah KPI baru</b></summary>
    <form method="POST" action="{{ route('admin.master.kpis.store', $user) }}" style="margin-top:14px;display:flex;flex-direction:column;gap:12px">
        @csrf
        <div class="form-row">
            <label class="f" style="grid-column:span 2">Nama KPI<input type="text" name="name" required></label>
            <label class="f">Bobot (%)<input type="number" step="0.01" name="weight" required></label>
            <label class="f" style="grid-column:span 2">Keterangan target<input type="text" name="target_text"></label>
        </div>
        <div class="form-row">
            <label class="f" style="grid-column:span 2">Ukuran yang diisi staf<input type="text" name="part_label" required placeholder="mis. Followers baru"></label>
            <label class="f">Satuan<input type="text" name="part_unit"></label>
            <label class="f">Target/bulan<input type="number" step="0.01" name="part_target" required></label>
            <label class="f">Arah<select name="part_direction"><option value="higher">Makin tinggi makin baik</option><option value="lower">Makin rendah makin baik</option></select></label>
        </div>
        <p class="small muted">Setelah ditambah, bulan penilaian dan sub-target lain bisa diatur lewat tombol Ubah.</p>
        <div class="actions"><button class="btn primary" type="submit">Tambah KPI</button></div>
    </form>
</details>
@endsection

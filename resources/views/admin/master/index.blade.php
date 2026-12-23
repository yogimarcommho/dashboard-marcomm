@extends('layouts.app')
@section('title', 'Master KPI')
@php use App\Services\Scoring; @endphp
@section('content')
<div class="page-head"><div><h1>Master KPI</h1><p>Atur KPI per orang, pengguna, skala nilai, jadwal, dan tanggal merah.</p></div></div>

<div class="card">
    <div class="card-head"><div><h2>Pengguna & KPI</h2><p>Klik "Atur KPI" untuk mengubah KPI, bobot, dan target seseorang.</p></div></div>
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Nama</th><th>Email (login)</th><th>Peran</th><th>KPI</th><th>Total bobot</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            @php $total = $u->kpis->where('is_active', true)->sum('weight'); @endphp
            <tr>
                <td><span class="avatar" style="display:inline-flex;width:26px;height:26px;font-size:11px;vertical-align:middle;background:{{ $u->color }}">{{ $u->initials() }}</span> <b>{{ $u->name }}</b><div class="small muted">{{ $u->position }}</div></td>
                <td class="small">{{ $u->email }}</td>
                <td>{{ $u->isAdmin() ? 'Admin' : 'Staf' }}</td>
                <td>{{ $u->isAdmin() ? '–' : $u->kpis_count }}</td>
                <td>@if ($u->isAdmin())–@else<span class="chip {{ abs($total - 100) < 0.01 ? 'ok' : 'bad' }}">{{ Scoring::fmt($total) }}%</span>@endif</td>
                <td><span class="chip {{ $u->is_active ? 'ok' : 'gray' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="right nowrap">
                    @unless ($u->isAdmin())<a href="{{ route('admin.master.kpis', $u) }}">Atur KPI</a> · @endunless
                    <details style="display:inline"><summary style="display:inline;color:#C8001A;text-decoration:underline;font-weight:400">Ubah data</summary>
                        <form method="POST" action="{{ route('admin.master.users.update', $u) }}" class="card" style="position:absolute;right:40px;z-index:5;width:380px;text-align:left;display:flex;flex-direction:column;gap:10px;box-shadow:0 8px 24px #0002">
                            @csrf @method('PUT')
                            <label class="f">Nama<input type="text" name="name" value="{{ $u->name }}" required></label>
                            <label class="f">Email<input type="email" name="email" value="{{ $u->email }}" required></label>
                            <label class="f">Jabatan<input type="text" name="position" value="{{ $u->position }}"></label>
                            <div class="form-row">
                                <label class="f">Peran<select name="role"><option value="staff" @selected(!$u->isAdmin())>Staf</option><option value="admin" @selected($u->isAdmin())>Admin</option></select></label>
                                <label class="f">Warna<input type="text" name="color" value="{{ $u->color }}" pattern="#[0-9A-Fa-f]{6}"></label>
                            </div>
                            <label class="f">Kata sandi baru (kosongkan jika tidak diganti)<input type="text" name="password" minlength="8" autocomplete="off"></label>
                            <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> Akun aktif</label>
                            <div class="actions"><button class="btn primary sm" type="submit">Simpan</button></div>
                        </form>
                    </details>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <details style="margin-top:14px">
        <summary class="btn sm" style="display:inline-flex">+ Tambah pengguna</summary>
        <form method="POST" action="{{ route('admin.master.users.store') }}" style="margin-top:12px;display:flex;flex-direction:column;gap:12px">
            @csrf
            <div class="form-row">
                <label class="f">Nama<input type="text" name="name" value="{{ old('name') }}" required></label>
                <label class="f">Email (untuk login)<input type="email" name="email" value="{{ old('email') }}" required></label>
                <label class="f">Jabatan<input type="text" name="position" value="{{ old('position') }}"></label>
                <label class="f">Peran<select name="role"><option value="staff">Staf</option><option value="admin">Admin</option></select></label>
                <label class="f">Kata sandi awal<input type="text" name="password" minlength="8" required autocomplete="off"></label>
                <label class="f">Warna (opsional)<input type="text" name="color" placeholder="#1F5FAE" pattern="#[0-9A-Fa-f]{6}"></label>
            </div>
            <div class="actions"><button class="btn primary" type="submit">Tambah pengguna</button></div>
        </form>
    </details>
</div>

<div class="grid g2">
    <form method="POST" action="{{ route('admin.master.settings') }}" class="card" style="display:flex;flex-direction:column;gap:12px">
        @csrf @method('PUT')
        <div class="card-head" style="margin:0"><div><h2>Aturan penilaian & jadwal</h2><p>Berlaku untuk semua orang.</p></div></div>
        <div class="form-row">
            <label class="f">Tahun KPI<input type="number" name="year" value="{{ $settings['year'] }}" required></label>
            <label class="f">Batas submit (tanggal)<input type="number" name="submit_day" min="1" max="28" value="{{ $settings['submit_day'] }}" required></label>
            <label class="f">Tanggal review<input type="number" name="review_day" min="1" max="28" value="{{ $settings['review_day'] }}" required></label>
            <label class="f">Batas pencapaian per KPI (%)<input type="number" name="achievement_cap" min="100" max="200" value="{{ $settings['achievement_cap'] }}" required></label>
        </div>
        <label class="f">Skala nilai (nilai:batas bawah, dari tertinggi)<input type="text" name="grade_scale" value="{{ $settings['grade_scale'] }}" required></label>
        <p class="small muted">Skor dibulatkan dulu; nilai tepat di batas masuk nilai yang lebih tinggi (110 → A+, 100 → A, 98 → B). Hari kerja: Senin–Sabtu tanpa tanggal merah.</p>
        <div class="actions"><button class="btn primary" type="submit">Simpan pengaturan</button></div>
    </form>

    <div class="card">
        <div class="card-head"><div><h2>Tanggal merah & cuti bersama</h2><p>Dipakai untuk menghitung hari kerja dan SLA.</p></div></div>
        <form method="POST" action="{{ route('admin.master.holidays.store') }}" class="form-row" style="grid-template-columns:150px 1fr auto;align-items:end;margin-bottom:12px">
            @csrf
            <label class="f">Tanggal<input type="date" name="date" required></label>
            <label class="f">Keterangan<input type="text" name="name" required></label>
            <button class="btn" type="submit">Tambah</button>
        </form>
        <div class="table-wrap" style="max-height:420px;overflow-y:auto">
        <table class="t">
            <thead><tr><th>Tanggal</th><th>Keterangan</th><th></th></tr></thead>
            <tbody>
            @forelse ($holidays as $h)
                <tr><td class="nowrap">{{ $h->date->translatedFormat('D, j M Y') }}</td><td>{{ $h->name }}</td>
                    <td class="right"><form method="POST" action="{{ route('admin.master.holidays.destroy', $h) }}" onsubmit="return confirm('Hapus tanggal ini?')">@csrf @method('DELETE')<button class="btn link" type="submit">Hapus</button></form></td></tr>
            @empty
                <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection

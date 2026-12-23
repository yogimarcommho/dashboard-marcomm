@extends('layouts.app')
@section('title', 'Kalender Kerja')
@php
    $me = auth()->user();
    $prev = $first->copy()->subMonth()->format('Y-m');
    $next = $first->copy()->addMonth()->format('Y-m');
    $q = fn ($extra) => array_filter(array_merge(['lihat' => $me->isAdmin() ? null : $scope, 'orang' => $filterUser], $extra), fn ($v) => $v !== null);
@endphp
@section('content')
<div class="page-head">
    <div><h1>Kalender Kerja · {{ $first->translatedFormat('F Y') }}</h1><p>Terhubung dengan Meja Kerja: tugas, deadline SLA, meeting, jadwal konten/iklan/blast, dan tanggal merah.</p></div>
    <div class="actions">
        @unless ($me->isAdmin())
            <div class="tabs" role="group" aria-label="Tampilkan jadwal">
                <a href="{{ route('calendar', ['bulan' => $first->format('Y-m'), 'lihat' => 'saya']) }}" class="{{ $scope === 'saya' ? 'active' : '' }}">Saya</a>
                <a href="{{ route('calendar', ['bulan' => $first->format('Y-m'), 'lihat' => 'tim']) }}" class="{{ $scope === 'tim' ? 'active' : '' }}">Tim</a>
            </div>
        @else
            <form method="GET" class="inline-form"><input type="hidden" name="bulan" value="{{ $first->format('Y-m') }}">
                <select name="orang" onchange="this.form.submit()" aria-label="Filter anggota" style="width:auto"><option value="">Semua anggota</option>@foreach ($staff as $s)<option value="{{ $s->id }}" @selected($filterUser === $s->id)>{{ $s->name }}</option>@endforeach</select></form>
        @endunless
        <a class="btn" href="{{ route('calendar', $q(['bulan' => $prev])) }}" aria-label="Bulan sebelumnya">‹</a>
        <a class="btn" href="{{ route('calendar', $q(['bulan' => now()->format('Y-m')])) }}">Hari ini</a>
        <a class="btn" href="{{ route('calendar', $q(['bulan' => $next])) }}" aria-label="Bulan berikutnya">›</a>
    </div>
</div>

@if ($scope === 'tim' || $me->isAdmin())
<div class="legend">@foreach ($staff as $s)<span><i style="background:{{ $s->color }}"></i>{{ $s->name }}</span>@endforeach<span><i style="background:#C8001A"></i>Tanggal merah</span></div>
@endif

<div class="cal">
    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $i => $h)<div class="dh {{ $i === 6 ? 'red' : '' }}">{{ $h }}</div>@endforeach
    @foreach ($days as $d)
        <div class="d {{ $d['in'] ? '' : 'out' }} {{ $d['red'] ? 'red' : '' }} {{ $d['today'] ? 'today' : '' }}">
            <span class="n">{{ $d['date']->day }}</span>
            @foreach ($d['items'] as $it)
                @if (!empty($it['url']))
                    <a class="ev {{ !empty($it['done']) ? 'done' : '' }}" href="{{ $it['url'] }}" style="border-color:{{ $it['c'] }}" title="{{ $it['t'] }}">{{ $it['t'] }}</a>
                @else
                    <span class="ev {{ !empty($it['holiday']) ? 'hol' : '' }} {{ !empty($it['done']) ? 'done' : '' }}" style="border-color:{{ $it['c'] }}" title="{{ $it['t'] }}">{{ $it['t'] }}
                        @if (!empty($it['canDelete']))<form method="POST" action="{{ route('calendar.destroy', $it['event']) }}" class="inline-form" onsubmit="return confirm('Hapus kegiatan ini?')">@csrf @method('DELETE')<button type="submit" class="btn link" style="font-size:11px" aria-label="Hapus kegiatan">✕</button></form>@endif
                    </span>
                @endif
            @endforeach
        </div>
    @endforeach
</div>

<form method="POST" action="{{ route('calendar.store') }}" class="card form-row" style="align-items:end">
    @csrf
    <label class="f" style="grid-column:span 2">Tambah kegiatan<input type="text" name="title" required placeholder="Misalnya: Pameran PTC Mall"></label>
    <label class="f">Tanggal<input type="date" name="date" required value="{{ $first->isSameMonth(now()) ? today()->toDateString() : $first->toDateString() }}"></label>
    @if ($me->isAdmin())
        <label class="f">Untuk<select name="user_id"><option value="">Semua tim</option>@foreach ($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach<option value="{{ $me->id }}">Saya</option></select></label>
    @endif
    <button class="btn primary" type="submit">Tambah</button>
</form>
@endsection

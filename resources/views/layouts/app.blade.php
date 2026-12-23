<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KPI Marcomm') · KPI Marcomm {{ \App\Services\Scoring::year() }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
</head>
<body>
@php
    $me = auth()->user();
    $waiting = $me->isAdmin() ? \App\Models\Report::where('status', 'submitted')->count() : 0;
    $revisi = !$me->isAdmin() ? \App\Models\Report::where('user_id', $me->id)->where('status', 'revision')->count() : 0;
    $openTasks = \App\Models\Task::where('assignee_id', $me->id)->open()->whereNotNull('due_date')->where('due_date', '<=', today()->toDateString())->count();
    $nav = $me->isAdmin()
        ? [
            ['Meja Kerja', 'workspace', 'workspace*', $openTasks],
            ['Dashboard Tim', 'admin.dashboard', 'admin.dashboard', 0],
            ['Kalender Kerja', 'calendar', 'calendar', 0],
            ['Review Laporan', 'admin.review.index', 'admin.review.*', $waiting],
            ['Performa per Orang', 'performance', 'performance', 0],
            ['Rekap Laporan', 'admin.recap', 'admin.recap', 0],
            ['Penilaian Akhir Tahun', 'admin.appraisal.index', 'admin.appraisal.*', 0],
            ['Stok Souvenir', 'stock.index', 'stock.*', 0],
            ['Master KPI', 'admin.master', 'admin.master*', 0],
        ]
        : array_values(array_filter([
            ['Meja Kerja', 'workspace', 'workspace*', $openTasks],
            ['Kalender Kerja', 'calendar', 'calendar', 0],
            $me->workspace === 'rafi' ? ['Stok Souvenir', 'stock.index', 'stock.*', 0] : null,
            $me->workspace === 'bowo' ? ['Job Desain', 'jobs.index', 'jobs.*', 0] : null,
            ['Input Laporan', 'reports.index', 'reports.*', $revisi],
            ['Performa Saya', 'performance', 'performance', 0],
        ]));
@endphp
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">TAG</div>
            <div><b>Marcomm KPI</b><span>{{ \App\Services\Scoring::year() }}{{ $me->isAdmin() ? ' · Admin' : '' }}</span></div>
        </div>
        <nav class="nav" aria-label="Menu utama">
            @foreach ($nav as [$label, $route, $pattern, $badge])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">
                    <span>{{ $label }}</span>
                    @if ($badge > 0)<span class="badge">{{ $badge }}</span>@endif
                </a>
            @endforeach
        </nav>
        <div class="side-foot">
            <div class="who">
                <div class="avatar" style="background:{{ $me->color }}">{{ $me->initials() }}</div>
                <div><b>{{ $me->name }}</b><span>{{ $me->isAdmin() ? 'Admin · ' : '' }}{{ $me->position }}</span></div>
            </div>
            <div class="side-links">
                <a href="{{ route('password.edit') }}">Ganti kata sandi</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
            </div>
        </div>
    </aside>
    <main class="main">
        @if (session('ok'))<div class="alert ok" role="status">{{ session('ok') }}</div>@endif
        @if (session('error'))<div class="alert error" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any())
            <div class="alert error" role="alert">Periksa lagi isian berikut:
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>

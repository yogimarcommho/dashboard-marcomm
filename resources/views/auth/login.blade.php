<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · KPI Marcomm</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
</head>
<body>
<div class="login">
    <div class="login-side">
        <div class="brand" style="padding:0"><div class="brand-logo">TAG</div><div><b>Marcomm KPI {{ \App\Services\Scoring::year() }}</b></div></div>
        <div>
            <h1>Satu tempat untuk laporan, review, dan penilaian tim Marcomm.</h1>
            <ul style="margin:22px 0 0;padding-left:18px;color:#C9CED6;line-height:1.9">
                <li>Submit laporan bulanan paling lambat tanggal {{ \App\Models\Setting::get('submit_day') }}</li>
                <li>Review head marketing setiap tanggal {{ \App\Models\Setting::get('review_day') }}</li>
                <li>Laporan per bulan, kuartal, dan semester</li>
            </ul>
        </div>
        <div class="small" style="color:#8B93A0">Tunas Auto Graha · Toyota Sumatera Selatan</div>
    </div>
    <main class="login-main">
        <form method="POST" action="{{ url('/login') }}" class="login-card">
            @csrf
            <div><h1 style="font-size:24px">Masuk</h1><p class="muted" style="margin-top:6px">Pakai akun yang dibuat admin Marcomm.</p></div>
            @if ($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
            <label class="f">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
            <label class="f">Kata sandi<input type="password" name="password" required autocomplete="current-password"></label>
            <label style="display:flex;gap:8px;align-items:center;color:#4A5260"><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Ingat saya di perangkat ini</label>
            <button class="btn primary" type="submit" style="height:44px">Masuk</button>
            <p class="small muted">Lupa kata sandi? Hubungi admin Marcomm untuk reset.</p>
        </form>
    </main>
</div>
</body>
</html>

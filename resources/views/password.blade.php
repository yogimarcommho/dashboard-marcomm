@extends('layouts.app')
@section('title', 'Ganti kata sandi')
@section('content')
<div class="page-head"><div><h1>Ganti kata sandi</h1><p>Minimal 8 karakter.</p></div></div>
<form method="POST" action="{{ route('password.update') }}" class="card" style="max-width:460px;display:flex;flex-direction:column;gap:14px">
    @csrf @method('PUT')
    <label class="f">Kata sandi lama<input type="password" name="current_password" required autocomplete="current-password"></label>
    <label class="f">Kata sandi baru<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label class="f">Ulangi kata sandi baru<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
    <div class="actions"><button class="btn primary" type="submit">Simpan</button></div>
</form>
@endsection

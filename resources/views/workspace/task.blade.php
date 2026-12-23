@extends('layouts.app')
@section('title', $task->title)
@php
    use App\Models\Task;
    $me = auth()->user();
    $isAssignee = $task->assignee_id === $me->id;
    [$kl, $kc] = $task->kindLabel();
    [$dl, $dc] = $task->dueBadge();
@endphp
@section('content')
<div class="page-head">
    <div><h1>{{ $task->title }}</h1>
        <p>PIC: <b>{{ $task->assignee->name }}</b> · dibuat {{ $task->creator->name }} {{ $task->created_at->translatedFormat('j M Y') }}
            · tenggat {{ $task->due_date?->translatedFormat('l, j F Y') ?? 'tidak ada' }}</p></div>
    <div class="actions"><span class="chip {{ $kc }}">{{ $kl }}</span><span class="chip {{ $dc }}">{{ $dl }}</span><a class="btn" href="{{ route('workspace') }}">← Meja Kerja</a></div>
</div>

<div class="grid g2">
    <div class="card" style="display:flex;flex-direction:column;gap:14px">
        <h2>Detail</h2>
        @if ($task->notes)<p style="white-space:pre-line">{{ $task->notes }}</p>@else<p class="muted">Tidak ada catatan.</p>@endif
        <div class="small muted">Prioritas: {{ Task::PRIORITY[$task->priority] ?? $task->priority }}@if ($task->kpi) · Terkait KPI: {{ $task->kpi->name }}@endif
            @if ($task->completed_at) · selesai {{ $task->completed_at->format('d/m/Y H:i') }}@endif
            @if ($task->meeting) · meeting {{ $task->meeting->date->format('d/m/Y') }} 🔒@endif</div>

        @if (($isAssignee || $me->isAdmin()) && $task->status !== 'batal')
        <form method="POST" action="{{ route('tasks.update', $task) }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:10px">
            @csrf
            <div class="form-row">
                <label class="f">Status
                    <select name="status">@foreach (['baru' => 'Baru', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai'] as $k => $l)<option value="{{ $k }}" @selected($task->status === $k)>{{ $l }}</option>@endforeach</select>
                </label>
                <label class="f">File {{ $task->meeting_id ? '(MOM wajib diunggah)' : '(opsional)' }}<input type="file" name="file"></label>
            </div>
            <label class="f">Update / catatan progres<textarea name="body" rows="2" placeholder="Misalnya: sudah 120 dari 200 data terkumpul"></textarea></label>
            <div class="actions"><button class="btn primary" type="submit">Simpan update</button></div>
        </form>
        @endif

        @if ($isAssignee && $task->kind === 'delegasi' && !$task->isClosed())
        <details>
            <summary class="btn sm" style="display:inline-flex">Minta mundur tenggat</summary>
            <form method="POST" action="{{ route('tasks.extension', $task) }}" class="form-row" style="align-items:end;margin-top:10px">
                @csrf
                <label class="f">Tenggat baru<input type="date" name="ext_date" required></label>
                <label class="f" style="grid-column:span 2">Alasan<input type="text" name="ext_reason" required></label>
                <button class="btn" type="submit">Kirim permintaan</button>
            </form>
        </details>
        @endif
        @if ($task->ext_status)<div class="alert {{ $task->ext_status === 'menunggu' ? 'warn' : ($task->ext_status === 'disetujui' ? 'ok' : 'error') }}">Permintaan mundur ke {{ $task->ext_date?->format('d/m/Y') }}: {{ ['menunggu' => 'menunggu keputusan', 'disetujui' => 'disetujui', 'ditolak' => 'ditolak'][$task->ext_status] }}.</div>
            @if ($me->isAdmin() && $task->ext_status === 'menunggu')
                <form method="POST" action="{{ route('admin.tasks.extension', $task) }}" class="actions" style="justify-content:flex-start">@csrf<button class="btn sm primary" name="decision" value="setuju">Setujui</button><button class="btn sm" name="decision" value="tolak">Tolak</button></form>
            @endif
        @endif

        @if (($task->created_by === $me->id && $task->kind !== 'sistem' && !$task->meeting_id) || ($me->isAdmin() && !$task->meeting_id))
            <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Hapus tugas ini?')">@csrf @method('DELETE')<button class="btn link" type="submit">Hapus tugas</button></form>
        @endif
    </div>
    <div class="card">
        <h2 style="margin-bottom:12px">Riwayat & update</h2>
        <div class="thread">
            @forelse ($task->updates as $u)
                <div class="msg"><span class="who">{{ $u->user->name }} · {{ $u->created_at->translatedFormat('j M Y H:i') }}</span>
                    @if ($u->body)<div style="white-space:pre-line">{{ $u->body }}</div>@endif
                    @if ($u->path)<div><a href="{{ route('tasks.file', $u) }}">📎 {{ $u->original_name }}</a></div>@endif
                </div>
            @empty
                <p class="muted">Belum ada update.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

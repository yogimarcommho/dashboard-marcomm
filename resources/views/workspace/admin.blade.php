@extends('layouts.app')
@section('title', 'Meja Kerja ' . $me->name)
@php use App\Models\DesignJob; use App\Models\Task; @endphp
@section('content')
<div class="page-head"><div><h1>Meja Kerja {{ $me->name }}</h1><p>{{ now()->translatedFormat('l, j F Y') }} · pekerjaan Anda dan tugas yang Anda berikan ke tim</p></div></div>

@php $approvals = $extensions->count() + $typeChanges->count() + $noStandard->count() + $approvalJobs->count() + $waitingReports; @endphp
<div class="grid g4">
    <div class="card stat"><div class="label">Tugas saya terbuka</div><div class="value">{{ $mine->count() }}</div><div class="note">{{ $mine->filter->isOverdue()->count() }} terlambat</div></div>
    <div class="card stat"><div class="label">Didelegasikan terbuka</div><div class="value">{{ $delegated->filter(fn ($t) => !$t->isClosed())->count() }}</div><div class="note">{{ $delegated->filter->isOverdue()->count() }} terlambat</div></div>
    <div class="card stat"><div class="label">Menunggu keputusan saya</div><div class="value" style="color:{{ $approvals ? '#C8001A' : 'inherit' }}">{{ $approvals }}</div><div class="note">approval, permintaan, laporan</div></div>
    <div class="card stat"><div class="label">Laporan menunggu review</div><div class="value">{{ $waitingReports }}</div><div class="note"><a href="{{ route('admin.review.index') }}">Buka review →</a></div></div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Beri tugas baru</h2><p>Pilih PIC: diri sendiri atau anggota tim. Tugas langsung muncul di Meja Kerja PIC.</p></div><span class="chip info">Terhubung ke Meja Kerja tim</span></div>
    <form method="POST" action="{{ route('tasks.store') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:12px" id="task-form">
        @csrf
        <div class="form-row">
            <label class="f" style="grid-column:span 2">Tugas<input type="text" name="title" value="{{ old('title') }}" required></label>
            <label class="f">PIC
                <select name="assignee_id" id="pic" onchange="picChanged()">
                    <option value="{{ $me->id }}">Saya sendiri</option>
                    @foreach ($staff as $s)<option value="{{ $s->id }}" @selected(old('assignee_id') == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </label>
            <label class="f"><span id="due-label">Tenggat</span><input type="date" name="due_date" value="{{ old('due_date') }}"></label>
            <label class="f">Prioritas<select name="priority"><option value="normal">Normal</option><option value="tinggi">Tinggi</option><option value="rendah">Rendah</option></select></label>
        </div>
        <div class="form-row">
            <label class="f" id="sla-box" style="display:none">Kelas SLA (khusus Bowo)
                <select name="sla_class" id="sla" onchange="picChanged()">
                    <option value="">Tidak pakai SLA (di luar KPI)</option>
                    @foreach (DesignJob::CLASSES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            </label>
            <label class="f" id="branch-box" style="display:none">Cabang
                <select name="branch"><option value="">–</option>@foreach ($branches as $b)<option>{{ $b }}</option>@endforeach</select>
            </label>
            <label class="f" id="kpi-box" style="display:none">Terkait KPI
                <select name="kpi_id" id="kpi"><option value="">Tidak (di luar KPI)</option></select>
            </label>
            <label class="f" style="grid-column:span 2">Catatan / isi brief<input type="text" name="notes" value="{{ old('notes') }}"></label>
            <label class="f">Lampiran (opsional)<input type="file" name="file"></label>
        </div>
        <div class="actions" style="justify-content:space-between">
            <span class="small muted" id="form-hint">Tugas untuk diri sendiri tidak memengaruhi nilai KPI.</span>
            <button class="btn primary" type="submit" id="send-btn">Kirim tugas</button>
        </div>
    </form>
</div>

@if ($approvals)
<div class="card">
    <div class="card-head"><div><h2>Menunggu keputusan Anda</h2></div></div>
    <div style="display:flex;flex-direction:column;gap:10px">
        @foreach ($extensions as $t)
            <div class="alert warn" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center">
                <span><b>{{ $t->assignee->name }}</b> minta tenggat "<a href="{{ route('tasks.show', $t) }}">{{ $t->title }}</a>" dimundurkan dari {{ $t->due_date?->format('d/m') ?? '–' }} ke <b>{{ $t->ext_date->format('d/m/Y') }}</b>. Alasan: {{ $t->ext_reason }}</span>
                <form method="POST" action="{{ route('admin.tasks.extension', $t) }}" class="actions">@csrf
                    <button class="btn sm primary" name="decision" value="setuju">Setujui</button><button class="btn sm" name="decision" value="tolak">Tolak</button></form>
            </div>
        @endforeach
        @foreach ($approvalJobs as $j)
            <div class="alert warn" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center">
                <span><b>{{ $j->assignee->name }}</b> mengajukan desain <b>{{ $j->title }}</b> untuk approval ({{ $j->approval_requested_at?->diffForHumans() }}).</span>
                <form method="POST" action="{{ route('admin.jobs.review', $j) }}" class="actions">@csrf
                    <button class="btn sm primary" name="decision" value="setuju">Setujui</button><button class="btn sm" name="decision" value="revisi">Minta revisi</button></form>
            </div>
        @endforeach
        @foreach ($typeChanges as $c)
            <div class="alert warn">
                <b>{{ $c->requester->name }}</b> mengajukan <b>{{ $c->souvenir->name }}</b> ({{ $c->souvenir->code }}) dari {{ $c->from_type }} menjadi <b>{{ $c->to_type }}</b>. Alasan: {{ $c->reason }}
                <form method="POST" action="{{ route('admin.souvenir.decide', $c) }}" class="actions" style="justify-content:flex-start;margin-top:8px">@csrf
                    @if ($c->to_type === 'rutin')
                        <input type="number" name="branch_standard" min="1" placeholder="Stok standar per cabang" style="width:200px" value="{{ $c->souvenir->branch_standard }}">
                        <input type="number" name="global_standard" min="1" placeholder="Stok standar gudang" style="width:180px" value="{{ $c->souvenir->global_standard }}">
                    @endif
                    <button class="btn sm primary" name="decision" value="setuju">Setujui</button><button class="btn sm" name="decision" value="tolak">Tolak</button>
                </form>
            </div>
        @endforeach
        @foreach ($noStandard as $s)
            <div class="alert warn">Souvenir rutin <b>{{ $s->name }}</b> ({{ $s->code }}) belum punya stok standar, jadi status restock belum bisa dihitung. <a href="{{ route('stock.index') }}#souvenir-{{ $s->id }}">Isi stok standar →</a></div>
        @endforeach
        @if ($waitingReports)<div class="alert warn">{{ $waitingReports }} laporan bulanan menunggu review. <a href="{{ route('admin.review.index') }}">Buka review →</a></div>@endif
    </div>
</div>
@endif

<div class="grid g2">
    <div class="card">
        <div class="card-head"><div><h2>Tugas saya</h2><p>Pekerjaan pribadi Anda</p></div></div>
        @forelse ($mine as $task) @include('partials.task', ['task' => $task]) @empty <p class="muted">Tidak ada tugas terbuka.</p> @endforelse
    </div>
    <div class="card">
        <div class="card-head"><div><h2>Beban kerja tim</h2><p>Tugas terbuka saat ini, termasuk tugas di luar KPI yang mereka tambahkan sendiri</p></div></div>
        <div class="table-wrap">
        <table class="t">
            <thead><tr><th>Anggota</th><th class="right">KPI/SLA</th><th class="right">Dari saya</th><th class="right">Di luar KPI</th><th class="right">Terlambat</th></tr></thead>
            <tbody>
            @foreach ($workload as $w)
                <tr><td><a href="{{ route('workspace.user', $w['user']) }}">{{ $w['user']->name }}</a></td><td class="right">{{ $w['kpi'] }}</td><td class="right">{{ $w['delegasi'] }}</td><td class="right">{{ $w['pribadi'] }}</td>
                    <td class="right">@if ($w['late'])<b style="color:#B00018">{{ $w['late'] }}</b>@else 0 @endif</td></tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><div><h2>Tugas yang saya berikan</h2><p>Status dan update diisi PIC dari Meja Kerja masing-masing</p></div></div>
    @if ($delegated->isEmpty())
        <p class="muted">Belum ada tugas yang diberikan.</p>
    @else
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Tugas</th><th>PIC</th><th>Tenggat</th><th>Status</th><th>Update terakhir</th></tr></thead>
        <tbody>
        @foreach ($delegated as $t)
            @php [$dl, $dc] = $t->dueBadge(); $u = $t->updates->first(); @endphp
            <tr>
                <td><a href="{{ route('tasks.show', $t) }}"><b>{{ $t->title }}</b></a></td>
                <td>{{ $t->assignee->name }}</td>
                <td class="nowrap">{{ $t->due_date?->format('d/m/Y') ?? '–' }}</td>
                <td><span class="chip {{ $t->isClosed() ? ($t->isDone() ? 'ok' : 'gray') : ($t->isOverdue() ? 'bad' : ($t->status === 'dikerjakan' ? 'info' : 'gray')) }}">{{ $t->isOverdue() ? 'Terlambat' : Task::STATUS[$t->status] }}</span>
                    @if ($t->ext_status === 'menunggu')<span class="chip warn">Minta mundur</span>@endif</td>
                <td class="small">{{ $u ? $u->user->name . ' · ' . $u->created_at->format('d/m') . ': ' . \Illuminate\Support\Str::limit($u->body ?? ($u->original_name ? 'mengunggah ' . $u->original_name : ''), 70) : '–' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>

<div class="card">
    <div class="card-head"><div><h2>Monthly meeting & MOM</h2><p>Tanggal meeting dari Anda 🔒. Tugas MOM otomatis masuk ke PIC dengan batas H+7 hari kerja.</p></div></div>
    <form method="POST" action="{{ route('admin.meetings.store') }}" class="form-row" style="align-items:end;margin-bottom:12px">
        @csrf
        <label class="f" style="grid-column:span 2">Nama meeting<input type="text" name="title" value="Monthly meeting" required></label>
        <label class="f">Tanggal<input type="date" name="date" required></label>
        <label class="f">PIC MOM<select name="pic_id">@foreach ($staff as $s)<option value="{{ $s->id }}" @selected($momPic && $momPic->id === $s->id)>{{ $s->name }}</option>@endforeach</select></label>
        <button class="btn primary" type="submit">Jadwalkan</button>
    </form>
    @if ($meetings->isNotEmpty())
    <div class="table-wrap">
    <table class="t">
        <thead><tr><th>Meeting</th><th>Tanggal</th><th>PIC MOM</th><th>Batas MOM</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($meetings as $m)
            @php $mt = $m->momTask; @endphp
            <tr>
                <td>{{ $m->title }}</td>
                <td><form method="POST" action="{{ route('admin.meetings.update', $m) }}" class="inline-form">@csrf @method('PUT')<input type="date" name="date" value="{{ $m->date->toDateString() }}" onchange="this.form.submit()" style="height:32px;width:auto" aria-label="Ubah tanggal meeting"></form></td>
                <td>{{ $mt?->assignee->name ?? '–' }}</td>
                <td class="nowrap">{{ $mt?->due_date?->format('d/m/Y') ?? '–' }}</td>
                <td>@if ($mt)<a href="{{ route('tasks.show', $mt) }}"><span class="chip {{ $mt->isDone() ? ($mt->onTime() ? 'ok' : 'warn') : ($mt->isOverdue() ? 'bad' : 'gray') }}">{{ $mt->isDone() ? ($mt->onTime() ? 'Tepat waktu' : 'Terlambat') : ($mt->isOverdue() ? 'Terlambat' : 'Belum') }}</span></a>@endif</td>
                <td class="right"><form method="POST" action="{{ route('admin.meetings.destroy', $m) }}" onsubmit="return confirm('Hapus meeting ini beserta tugas MOM-nya?')">@csrf @method('DELETE')<button class="btn link" type="submit">Hapus</button></form></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>

<script>
    const BOWO = @json($bowoIds);
    const KPIS = @json($kpisByUser->map(fn ($g) => $g->map(fn ($k) => ['id' => $k->id, 'name' => $k->name])->values()));
    const ME = {{ $me->id }};
    function picChanged() {
        const id = parseInt(document.getElementById('pic').value, 10);
        const isBowo = BOWO.includes(id);
        const sla = document.getElementById('sla').value;
        document.getElementById('sla-box').style.display = isBowo ? '' : 'none';
        document.getElementById('branch-box').style.display = isBowo && sla ? '' : 'none';
        document.getElementById('kpi-box').style.display = (!isBowo && id !== ME) ? '' : 'none';
        if (!isBowo) { document.getElementById('sla').value = ''; }
        const sel = document.getElementById('kpi');
        sel.innerHTML = '<option value="">Tidak (di luar KPI)</option>';
        (KPIS[id] || []).forEach(k => { const o = document.createElement('option'); o.value = k.id; o.textContent = k.name; sel.appendChild(o); });
        const name = document.getElementById('pic').selectedOptions[0].textContent.trim();
        document.getElementById('due-label').textContent = isBowo && sla === 'rutin' ? 'Tenggat (otomatis 24 hari kerja)' : (isBowo && sla ? 'Target selesai (kosongkan = otomatis)' : 'Tenggat');
        document.getElementById('form-hint').textContent = id === ME ? 'Tugas untuk diri sendiri tidak memengaruhi nilai KPI.'
            : (isBowo && sla ? 'Dengan kelas SLA, tugas langsung jadi brief: hitungan SLA mulai hari ini dan deadline dihitung otomatis.' : 'Tugas langsung muncul di Meja Kerja ' + name + ' dengan label "Dari {{ $me->name }}".');
        document.getElementById('send-btn').textContent = id === ME ? 'Simpan tugas' : (isBowo && sla ? 'Kirim brief ke ' + name : 'Kirim tugas ke ' + name);
    }
    picChanged();
</script>
@endsection

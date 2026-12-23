@php use App\Models\DesignJob; $isAdmin = auth()->user()->isAdmin(); @endphp
@if ($jobs->isEmpty())
    <p class="muted">Belum ada job.</p>
@else
<div class="table-wrap">
<table class="t">
    <thead><tr>@if (!empty($showAssignee))<th>PIC</th>@endif<th style="min-width:200px">Job</th><th>Kelas</th><th>Brief 🔒</th><th>Deadline</th><th>Tahap</th><th style="min-width:150px">Sisa hari kerja</th><th>Aksi</th></tr></thead>
    <tbody>
    @foreach ($jobs as $j)
        @php
            $rem = $j->finished_at ? null : $j->remainingDays();
            $ot = $j->onTime();
            $tone = $j->finished_at ? ($ot ? 'ok' : 'bad') : ($rem < 0 ? 'bad' : ($rem <= 3 ? 'warn' : 'info'));
        @endphp
        <tr>
            @if (!empty($showAssignee))<td>{{ $j->assignee->name }}</td>@endif
            <td><b>{{ $j->title }}</b><div class="small muted">{{ $j->branch ?: '–' }}@if ($j->brief_path) · <a href="{{ route('jobs.file', [$j, 'brief']) }}">lampiran brief</a>@endif</div>
                @if ($j->details)<div class="small">{{ \Illuminate\Support\Str::limit($j->details, 120) }}</div>@endif</td>
            <td class="small">{{ ucfirst($j->sla_class) }}</td>
            <td class="nowrap small">{{ $j->brief_at->format('d/m/Y') }}</td>
            <td class="nowrap small">{{ $j->effectiveDeadline()->format('d/m/Y') }}@if ($j->allowanceDays())<div class="muted">+{{ $j->allowanceDays() }} hari penyesuaian</div>@endif</td>
            <td><span class="chip {{ $j->stage === 'approval' ? 'warn' : ($j->stage === 'selesai' ? 'ok' : 'gray') }}">{{ DesignJob::STAGES[$j->stage] }}</span>@if ($j->revisions)<div class="small muted">{{ $j->revisions }}× revisi</div>@endif</td>
            <td>
                @if ($j->finished_at)
                    <span class="chip {{ $tone }}">{{ $ot ? 'Tepat SLA' : 'Lewat SLA' }}</span> <span class="small muted">{{ $j->daysUsed() }} hari kerja</span>
                    @if ($j->photo_path)<div class="small"><a href="{{ route('jobs.file', [$j, 'foto']) }}">foto implementasi</a></div>@endif
                @else
                    <div class="bar"><div class="track"><div class="fill {{ $tone }}" style="width:{{ $j->progress() }}%"></div></div><span class="nowrap small">{{ $rem < 0 ? 'lewat ' . abs($rem) : 'sisa ' . $rem }}</span></div>
                @endif
            </td>
            <td><div style="display:flex;flex-direction:column;gap:6px;align-items:flex-start;min-width:150px">
                @if (!$j->finished_at && empty($readonly) && $j->assignee_id === auth()->id())
                    <form method="POST" action="{{ route('jobs.stage', $j) }}" class="inline-form">@csrf
                        <select name="stage" onchange="this.form.submit()" aria-label="Ubah tahap" style="height:32px;width:170px">
                            <option value="" selected disabled>Ubah tahap…</option>
                            @foreach (['desain' => 'Desain', 'approval' => 'Ajukan approval', 'produksi' => 'Produksi', 'pemasangan' => 'Pemasangan'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                        </select>
                    </form>
                    <form method="POST" action="{{ route('jobs.finish', $j) }}" enctype="multipart/form-data" class="inline-form">@csrf
                        <label class="btn sm primary">Unggah foto implementasi<input type="file" name="photo" accept="image/*" style="display:none" onchange="this.form.submit()"></label>
                    </form>
                @endif
                @if ($isAdmin && $j->stage === 'approval')
                    <form method="POST" action="{{ route('admin.jobs.review', $j) }}" class="inline-form">@csrf
                        <button class="btn sm primary" name="decision" value="setuju">Setujui</button>
                        <button class="btn sm" name="decision" value="revisi">Revisi</button>
                    </form>
                @endif
                @if ($isAdmin && !empty($showAssignee))
                    <form method="POST" action="{{ route('admin.jobs.destroy', $j) }}" class="inline-form" onsubmit="return confirm('Hapus job ini?')">@csrf @method('DELETE')<button class="btn link small" type="submit">hapus</button></form>
                @endif
            </div></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@endif

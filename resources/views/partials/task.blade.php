@php
    [$kl, $kc] = $task->kindLabel();
    [$dl, $dc] = $task->dueBadge();
    $mineTask = $task->assignee_id === auth()->id();
@endphp
<div class="task {{ $task->isClosed() ? 'done' : '' }}">
    @if ($mineTask && empty($readonly) && $task->status !== 'batal')
        <form method="POST" action="{{ route('tasks.toggle', $task) }}" class="inline-form">@csrf
            <button class="check {{ $task->isDone() ? 'on' : '' }}" type="submit" aria-label="{{ $task->isDone() ? 'Buka lagi' : 'Tandai selesai' }}: {{ $task->title }}">{{ $task->isDone() ? '✓' : '' }}</button>
        </form>
    @else
        <span class="check {{ $task->isDone() ? 'on' : '' }}" aria-hidden="true">{{ $task->isDone() ? '✓' : '' }}</span>
    @endif
    <div class="body">
        <a class="title" href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
        <div class="meta">
            @if (!empty($showAssignee))<b>{{ $task->assignee->name }}</b> · @endif
            {{ $task->due_date ? 'Tenggat ' . $task->due_date->translatedFormat('D, j M') : 'Tanpa tenggat' }}
            @if ($task->priority === 'tinggi') · <b style="color:#B00018">prioritas tinggi</b>@endif
            @if ($task->kpi) · {{ $task->kpi->name }}@endif
            @if ($task->ext_status === 'menunggu') · <span style="color:#8A5300">minta mundur ke {{ $task->ext_date->format('d/m') }}</span>@endif
        </div>
    </div>
    <div class="tags"><span class="chip {{ $kc }}">{{ $kl }}</span><span class="chip {{ $dc }}">{{ $dl }}</span></div>
</div>

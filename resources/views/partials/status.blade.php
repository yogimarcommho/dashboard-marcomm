@php
    $map = ['draft' => 'gray', 'submitted' => 'info', 'revision' => 'warn', 'approved' => 'ok', 'pending' => 'gray'];
    $labels = \App\Models\Report::STATUS_LABEL + ['pending' => 'Menunggu', 'none' => 'Belum dibuat'];
@endphp
<span class="chip {{ $map[$status] ?? 'gray' }}">{{ $labels[$status] ?? $status }}</span>

@php
    $v = (float) ($value ?? 0);
    $tone = $v >= 100 ? 'ok' : ($v >= 90 ? 'info' : ($v >= 80 ? 'warn' : 'bad'));
    $cap = \App\Services\Scoring::cap();
@endphp
<div class="bar"><div class="track"><div class="fill {{ $tone }}" style="width:{{ min(100, $v / $cap * 100) }}%"></div></div><span class="nowrap" style="min-width:44px;text-align:right">{{ \App\Services\Scoring::fmt($v) }}%</span></div>

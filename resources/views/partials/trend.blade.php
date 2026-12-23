{{-- Grafik garis sederhana (SVG). $values: [1..12 => float|null] --}}
@php
    $w = 640; $h = 200; $pl = 36; $pr = 12; $pt = 14; $pb = 26;
    $vals = array_filter($values, fn ($v) => $v !== null);
    $min = $vals ? min(70, floor(min($vals) / 10) * 10) : 70;
    $max = $vals ? max(120, ceil(max($vals) / 10) * 10) : 120;
    $x = fn ($m) => $pl + ($m - 1) * ($w - $pl - $pr) / 11;
    $y = fn ($v) => $pt + ($max - $v) * ($h - $pt - $pb) / max(1, $max - $min);
    $pts = [];
    foreach ($values as $m => $v) { if ($v !== null) { $pts[] = round($x($m), 1) . ',' . round($y($v), 1); } }
    $color = $color ?? '#C8001A';
@endphp
<svg class="chart" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="{{ $label ?? 'Grafik tren skor' }}">
    @for ($g = $min; $g <= $max; $g += 10)
        <line x1="{{ $pl }}" x2="{{ $w - $pr }}" y1="{{ $y($g) }}" y2="{{ $y($g) }}" stroke="{{ $g == 100 ? '#9AA1AC' : '#EEF0F3' }}" stroke-dasharray="{{ $g == 100 ? '4 4' : '' }}"/>
        <text x="{{ $pl - 6 }}" y="{{ $y($g) + 4 }}" font-size="10" text-anchor="end" fill="#5B6472">{{ $g }}</text>
    @endfor
    @foreach (\App\Services\Scoring::MONTHS_SHORT as $m => $n)
        <text x="{{ $x($m) }}" y="{{ $h - 6 }}" font-size="10" text-anchor="middle" fill="#5B6472">{{ $n }}</text>
    @endforeach
    @if (count($pts) > 1)<polyline fill="none" stroke="{{ $color }}" stroke-width="2.5" points="{{ implode(' ', $pts) }}"/>@endif
    @foreach ($values as $m => $v)
        @if ($v !== null)
            <circle cx="{{ $x($m) }}" cy="{{ $y($v) }}" r="4" fill="#fff" stroke="{{ $color }}" stroke-width="2"/>
            <text x="{{ $x($m) }}" y="{{ $y($v) - 9 }}" font-size="10.5" text-anchor="middle" fill="#1A1F27">{{ \App\Services\Scoring::fmt($v) }}</text>
        @endif
    @endforeach
</svg>

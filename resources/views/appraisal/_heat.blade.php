@php
    use App\Services\Scoring;
    $tone = fn ($v) => $v === null ? 'h-none' : ($v >= 100 ? 'h-ok' : ($v >= 90 ? 'h-info' : ($v >= 80 ? 'h-warn' : 'h-bad')));
@endphp
<div class="table-wrap">
<table class="t heat">
    <thead><tr><th>KPI</th><th class="right">Bobot</th>@foreach (Scoring::MONTHS_SHORT as $n)<th style="text-align:center">{{ $n }}</th>@endforeach<th style="text-align:center">Rata-rata</th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr><td>{{ $r['kpi']->name }}</td><td class="right">{{ Scoring::fmt($r['kpi']->weight) }}%</td>
            @foreach (range(1, 12) as $m)@php $v = $r['months'][$m] ?? null; @endphp<td class="h {{ $tone($v) }}">{{ $v === null ? '·' : round($v) }}</td>@endforeach
            <td class="h {{ $tone($r['avg']) }}">{{ $r['avg'] === null ? '–' : Scoring::fmt($r['avg']) }}</td></tr>
    @endforeach
    </tbody>
</table>
</div>
<p class="small muted" style="margin-top:8px">Angka = pencapaian KPI (%) di laporan bulan itu. Titik = KPI tidak dinilai bulan itu atau laporan belum disubmit. Hijau ≥ 100 · biru 90–99 · kuning 80–89 · merah &lt; 80.</p>

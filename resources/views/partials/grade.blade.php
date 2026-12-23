@if ($score === null)
    <span class="chip gray">–</span>
@else
    <span class="chip {{ \App\Services\Scoring::gradeTone($score) }}">Nilai {{ \App\Services\Scoring::grade($score) }}</span>
@endif

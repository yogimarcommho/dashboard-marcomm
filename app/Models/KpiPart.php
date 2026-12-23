<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiPart extends Model
{
    protected $fillable = ['kpi_id', 'label', 'unit', 'target', 'target_overrides', 'direction', 'share', 'sort', 'auto_source'];

    protected function casts(): array
    {
        return ['target' => 'float', 'share' => 'float'];
    }

    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }

    /**
     * Target untuk bulan tertentu. Format target_overrides: "4-12:9;7:10"
     * (bulan atau rentang bulan, titik dua, nilai; dipisah titik koma).
     */
    public function targetFor(int $month): float
    {
        $target = (float) $this->target;
        foreach (array_filter(explode(';', (string) $this->target_overrides)) as $rule) {
            if (!str_contains($rule, ':')) {
                continue;
            }
            [$range, $value] = array_map('trim', explode(':', $rule, 2));
            [$from, $to] = str_contains($range, '-') ? array_map('intval', explode('-', $range, 2)) : [(int) $range, (int) $range];
            if ($month >= $from && $month <= $to && is_numeric($value)) {
                $target = (float) $value;
            }
        }
        return $target;
    }
}

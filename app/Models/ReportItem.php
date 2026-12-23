<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportItem extends Model
{
    protected $fillable = ['report_id', 'kpi_id', 'kpi_part_id', 'target', 'actual', 'note', 'evidence_link', 'status', 'review_note'];

    protected function casts(): array
    {
        return ['target' => 'float', 'actual' => 'float'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(KpiPart::class, 'kpi_part_id');
    }
}

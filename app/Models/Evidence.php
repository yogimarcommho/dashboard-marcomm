<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidence extends Model
{
    protected $table = 'evidences';

    protected $fillable = ['report_id', 'kpi_id', 'path', 'original_name', 'size'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}

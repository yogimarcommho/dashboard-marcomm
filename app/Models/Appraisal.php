<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appraisal extends Model
{
    protected $fillable = [
        'user_id', 'year', 'system_score', 'system_grade', 'final_grade', 'recommendation',
        'strengths', 'improvements', 'notes', 'status', 'decided_by', 'finalized_at',
    ];

    protected function casts(): array
    {
        return ['system_score' => 'float', 'finalized_at' => 'datetime'];
    }

    public const RECOMMENDATIONS = [
        'Pertahankan & beri apresiasi',
        'Layak dipertimbangkan promosi / kenaikan',
        'Pertahankan dengan coaching',
        'Perlu rencana perbaikan kinerja',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function decider(): BelongsTo { return $this->belongsTo(User::class, 'decided_by'); }

    public function isFinal(): bool { return $this->status === 'final'; }

    public function grade(): ?string { return $this->final_grade ?: $this->system_grade; }
}

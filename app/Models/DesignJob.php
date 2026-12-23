<?php

namespace App\Models;

use App\Services\WorkingDays;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignJob extends Model
{
    protected $fillable = [
        'assignee_id', 'created_by', 'title', 'branch', 'details', 'sla_class', 'brief_at', 'deadline', 'stage',
        'revisions', 'approval_requested_at', 'approval_wait_days', 'finished_at', 'photo_path', 'photo_name', 'brief_path', 'brief_name',
    ];

    protected function casts(): array
    {
        return ['brief_at' => 'datetime', 'deadline' => 'date', 'approval_requested_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public const CLASSES = [
        'rutin' => 'Rutin · 24 hari kerja',
        'menengah' => 'Project menengah · H-2 bulan (8 minggu)',
        'besar' => 'Project besar · H-3 bulan (12 minggu)',
    ];
    public const STAGES = ['desain' => 'Desain', 'approval' => 'Menunggu approval', 'revisi' => 'Revisi', 'produksi' => 'Produksi', 'pemasangan' => 'Pemasangan', 'selesai' => 'Selesai'];
    public const RUTIN_DAYS = 24;

    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assignee_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    /** Tambahan hari kerja yang tidak dihitung terhadap Bowo. */
    public function allowanceDays(): int
    {
        $far = in_array($this->branch, config('worklog.far_branches', []), true) ? 2 : 0;
        return $far + max(0, $this->revisions - 2) + (int) $this->approval_wait_days;
    }

    public function effectiveDeadline(): \Carbon\Carbon
    {
        return WorkingDays::addWorkingDays($this->deadline, $this->allowanceDays());
    }

    public function daysUsed(): int
    {
        return WorkingDays::between($this->brief_at, $this->finished_at ?? now());
    }

    public function remainingDays(): int
    {
        $end = $this->effectiveDeadline();
        return today()->lte($end) ? WorkingDays::between(today(), $end) : -WorkingDays::between($end, today());
    }

    public function onTime(): ?bool
    {
        if (!$this->finished_at) {
            return today()->gt($this->effectiveDeadline()) ? false : null;
        }
        return $this->finished_at->copy()->startOfDay()->lte($this->effectiveDeadline());
    }

    public function progress(): int
    {
        $total = max(1, WorkingDays::between($this->brief_at, $this->effectiveDeadline()));
        return (int) min(100, round($this->daysUsed() / $total * 100));
    }

    public static function computeDeadline(string $class, \Carbon\CarbonInterface $start): \Carbon\Carbon
    {
        return match ($class) {
            'menengah' => \Carbon\Carbon::parse($start)->startOfDay()->addWeeks(8),
            'besar' => \Carbon\Carbon::parse($start)->startOfDay()->addWeeks(12),
            default => WorkingDays::addWorkingDays($start, self::RUTIN_DAYS),
        };
    }
}

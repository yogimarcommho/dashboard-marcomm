<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'assignee_id', 'created_by', 'title', 'notes', 'due_date', 'priority', 'status', 'kind',
        'kpi_id', 'meeting_id', 'system_key', 'completed_at', 'ext_date', 'ext_reason', 'ext_status',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'ext_date' => 'date', 'completed_at' => 'datetime'];
    }

    public const STATUS = ['baru' => 'Baru', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'];
    public const PRIORITY = ['tinggi' => 'Tinggi', 'normal' => 'Normal', 'rendah' => 'Rendah'];

    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assignee_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function kpi(): BelongsTo { return $this->belongsTo(Kpi::class); }
    public function meeting(): BelongsTo { return $this->belongsTo(Meeting::class); }
    public function updates(): HasMany { return $this->hasMany(TaskUpdate::class)->orderByDesc('created_at')->orderByDesc('id'); }

    public function isDone(): bool { return $this->status === 'selesai'; }

    public function isClosed(): bool { return in_array($this->status, ['selesai', 'batal'], true); }

    public function isOverdue(): bool
    {
        return !$this->isClosed() && $this->due_date && $this->due_date->lt(today());
    }

    public function onTime(): ?bool
    {
        if (!$this->due_date) {
            return null;
        }
        if (!$this->completed_at) {
            return $this->due_date->lt(today()) ? false : null;
        }
        return $this->completed_at->copy()->startOfDay()->lte($this->due_date);
    }

    /** Label & warna chip tenggat. */
    public function dueBadge(): array
    {
        if ($this->isDone()) {
            return ['Selesai', 'ok'];
        }
        if ($this->status === 'batal') {
            return ['Dibatalkan', 'gray'];
        }
        if (!$this->due_date) {
            return ['Tanpa tenggat', 'gray'];
        }
        $diff = today()->diffInDays($this->due_date, false);
        if ($diff < 0) {
            return ['Terlambat ' . (int) abs($diff) . ' hari', 'bad'];
        }
        if ($diff == 0) {
            return ['Hari ini', 'bad'];
        }
        return ['Sisa ' . (int) $diff . ' hari', $diff <= 3 ? 'warn' : 'info'];
    }

    public function kindLabel(): array
    {
        return match ($this->kind) {
            'delegasi' => ['Dari ' . ($this->creator->name ?? 'Marcomm'), 'bad'],
            'sistem' => ['Tugas KPI', 'info'],
            default => [$this->kpi_id ? 'Terkait KPI' : 'Di luar KPI', $this->kpi_id ? 'info' : 'purple'],
        };
    }

    public function scopeOpen($q) { return $q->whereNotIn('status', ['selesai', 'batal']); }
}

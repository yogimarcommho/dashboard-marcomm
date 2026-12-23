<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $fillable = ['user_id', 'year', 'month', 'status', 'score', 'submitted_at', 'reviewed_at', 'review_note'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'score' => 'float'];
    }

    public const STATUS_LABEL = [
        'draft' => 'Draft',
        'submitted' => 'Menunggu review',
        'revision' => 'Perlu revisi',
        'approved' => 'Approved',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReportItem::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(Evidence::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'revision'], true);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }
}

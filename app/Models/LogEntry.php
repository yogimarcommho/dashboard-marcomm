<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogEntry extends Model
{
    protected $fillable = ['user_id', 'type', 'date', 'title', 'data'];

    protected function casts(): array { return ['date' => 'date', 'data' => 'array']; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function field(string $key): ?string
    {
        $v = $this->data[$key] ?? null;
        return $v === null || $v === '' ? null : (string) $v;
    }
}

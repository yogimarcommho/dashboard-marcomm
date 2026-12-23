<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    protected $fillable = ['user_id', 'title', 'date', 'notes', 'created_by'];

    protected function casts(): array { return ['date' => 'date']; }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

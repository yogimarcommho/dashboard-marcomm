<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockUpload extends Model
{
    protected $fillable = ['user_id', 'filename', 'status', 'saved_at'];

    protected function casts(): array { return ['saved_at' => 'datetime']; }

    public function rows(): HasMany { return $this->hasMany(StockRow::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

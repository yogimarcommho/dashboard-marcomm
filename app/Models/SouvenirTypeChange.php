<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SouvenirTypeChange extends Model
{
    protected $fillable = ['souvenir_id', 'from_type', 'to_type', 'reason', 'requested_by', 'decided_by', 'status'];

    public function souvenir(): BelongsTo { return $this->belongsTo(Souvenir::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
}

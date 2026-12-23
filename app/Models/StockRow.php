<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockRow extends Model
{
    protected $fillable = ['stock_upload_id', 'branch', 'code', 'name', 'category', 'qty', 'souvenir_id'];

    public function souvenir(): BelongsTo { return $this->belongsTo(Souvenir::class); }
}

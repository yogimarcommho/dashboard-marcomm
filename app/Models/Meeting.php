<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Meeting extends Model
{
    protected $fillable = ['title', 'date', 'created_by'];

    protected function casts(): array { return ['date' => 'date']; }

    public function momTask(): HasOne { return $this->hasOne(Task::class); }
}

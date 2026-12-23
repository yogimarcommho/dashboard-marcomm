<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'position', 'workspace', 'color', 'is_active', 'sort',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function kpis(): HasMany
    {
        return $this->hasMany(Kpi::class)->orderBy('sort');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [''];
        $ini = count($parts) > 1
            ? mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1)
            : mb_substr($parts[0], 0, 2);
        return mb_strtoupper($ini);
    }

    public function scopeStaff($query)
    {
        return $query->where('role', 'staff')->where('is_active', true)->orderBy('sort');
    }
}

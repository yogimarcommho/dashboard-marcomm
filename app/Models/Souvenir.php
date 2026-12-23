<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Souvenir extends Model
{
    protected $fillable = ['code', 'name', 'category', 'type', 'branch_standard', 'global_standard'];

    public const TYPES = ['rutin' => 'Rutin', 'seasonal' => 'Seasonal', 'arsip' => 'Arsip'];

    public function standards(): HasMany { return $this->hasMany(SouvenirStandard::class); }
    public function typeChanges(): HasMany { return $this->hasMany(SouvenirTypeChange::class)->latest(); }

    public function standardFor(string $branch): ?int
    {
        if (strcasecmp($branch, 'Gudang HO') === 0) {
            return $this->global_standard;
        }
        $this->loadMissing('standards');
        $override = $this->standards->first(fn ($s) => strcasecmp($s->branch, $branch) === 0);
        return $override?->standard ?? $this->branch_standard;
    }

    public function hasStandard(): bool
    {
        return $this->branch_standard !== null || $this->global_standard !== null;
    }
}

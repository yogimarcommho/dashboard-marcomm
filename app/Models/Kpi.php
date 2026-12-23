<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kpi extends Model
{
    protected $fillable = [
        'user_id', 'name', 'weight', 'target_text', 'measure_text', 'months', 'sort', 'is_active',
    ];

    protected function casts(): array
    {
        return ['weight' => 'float', 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(KpiPart::class)->orderBy('sort');
    }

    public function hasReports(): bool
    {
        return ReportItem::where('kpi_id', $this->id)->exists();
    }

    /** @return int[] */
    public function monthList(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $this->months))));
    }

    public function isAssessedIn(int $month): bool
    {
        return in_array($month, $this->monthList(), true);
    }

    public function monthsLabel(): string
    {
        $list = $this->monthList();
        if (count($list) === 12) {
            return 'Tiap bulan';
        }
        $names = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return implode(', ', array_map(fn ($m) => $names[$m] ?? $m, $list));
    }
}

<?php

namespace App\Services;

use App\Models\Kpi;
use App\Models\KpiPart;
use App\Models\Report;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;

class Scoring
{
    public const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    public const MONTHS_SHORT = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function cap(): float
    {
        return (float) Setting::get('achievement_cap', 120);
    }

    /** Pencapaian satu sub-target dalam persen (sudah dibatasi cap). */
    public static function partAchievement(?float $actual, float $target, string $direction): float
    {
        $cap = self::cap();
        if ($actual === null) {
            return 0.0;
        }
        if ($direction === 'lower') {
            if ($actual <= 0) {
                return $cap;
            }
            if ($target <= 0) {
                return 0.0;
            }
            $pct = $target / $actual * 100;
        } else {
            if ($target <= 0) {
                return $actual >= 0 ? 100.0 : 0.0;
            }
            $pct = $actual / $target * 100;
        }
        return max(0.0, min($cap, $pct));
    }

    /**
     * Pencapaian per KPI di laporan: rata-rata tertimbang sub-target (share).
     * @return array<int, float> kpi_id => persen
     */
    public static function kpiAchievements(Report $report): array
    {
        $report->loadMissing('items.part');
        $result = [];
        foreach ($report->items->groupBy('kpi_id') as $kpiId => $items) {
            $sumShare = 0.0;
            $sum = 0.0;
            foreach ($items as $item) {
                $share = (float) ($item->part->share ?? 1);
                $sumShare += $share;
                $sum += $share * self::partAchievement($item->actual, (float) $item->target, $item->part->direction ?? 'higher');
            }
            $result[$kpiId] = $sumShare > 0 ? $sum / $sumShare : 0.0;
        }
        return $result;
    }

    /**
     * Skor laporan = Σ(bobot × pencapaian) ÷ Σ bobot KPI yang dinilai bulan itu.
     * @return array{score: float, weight: float, earned: float}
     */
    public static function reportScore(Report $report): array
    {
        $report->loadMissing('items.kpi');
        $ach = self::kpiAchievements($report);
        $weight = 0.0;
        $earned = 0.0;
        foreach ($report->items->unique('kpi_id') as $item) {
            $w = (float) $item->kpi->weight;
            $weight += $w;
            $earned += $w * ($ach[$item->kpi_id] ?? 0) / 100;
        }
        $score = $weight > 0 ? $earned / $weight * 100 : 0.0;
        return ['score' => round($score, 2), 'weight' => $weight, 'earned' => round($earned, 2)];
    }

    /** @return array<string, int> grade => batas bawah, urut dari tertinggi */
    public static function gradeScale(): array
    {
        $scale = [];
        foreach (explode(',', (string) Setting::get('grade_scale')) as $pair) {
            if (!str_contains($pair, ':')) {
                continue;
            }
            [$g, $min] = array_map('trim', explode(':', $pair, 2));
            $scale[$g] = (int) $min;
        }
        arsort($scale);
        return $scale ?: ['A+' => 110, 'A' => 100, 'B' => 90, 'B-' => 80, 'C' => 70, 'D' => 0];
    }

    /** Nilai dibulatkan dulu; nilai tepat di batas masuk grade yang lebih tinggi. */
    public static function grade(?float $score): string
    {
        if ($score === null) {
            return '–';
        }
        $rounded = (int) round($score);
        foreach (self::gradeScale() as $g => $min) {
            if ($rounded >= $min) {
                return $g;
            }
        }
        return array_key_last(self::gradeScale());
    }

    public static function gradeTone(?float $score): string
    {
        if ($score === null) {
            return 'gray';
        }
        $r = round($score);
        return $r >= 100 ? 'ok' : ($r >= 90 ? 'info' : ($r >= 80 ? 'warn' : 'bad'));
    }

    /** Skor bulanan seorang staf (laporan yang sudah disubmit/approved). @return array<int, float|null> */
    public static function monthlyScores(User $user, int $year): array
    {
        $reports = Report::where('user_id', $user->id)->where('year', $year)
            ->whereIn('status', ['submitted', 'approved', 'revision'])->get()->keyBy('month');
        $out = [];
        foreach (range(1, 12) as $m) {
            $out[$m] = isset($reports[$m]) && $reports[$m]->score !== null ? (float) $reports[$m]->score : null;
        }
        return $out;
    }

    /** Rata-rata nilai yang ada. */
    public static function avg(array $values): ?float
    {
        $v = array_values(array_filter($values, fn ($x) => $x !== null));
        return $v ? round(array_sum($v) / count($v), 2) : null;
    }

    /** @return array{q: array<int, float|null>, s: array<int, float|null>, year: float|null} */
    public static function periodScores(array $monthly): array
    {
        $q = [];
        foreach ([1, 2, 3, 4] as $i) {
            $q[$i] = self::avg(array_intersect_key($monthly, array_flip(range($i * 3 - 2, $i * 3))));
        }
        $s = [
            1 => self::avg(array_intersect_key($monthly, array_flip(range(1, 6)))),
            2 => self::avg(array_intersect_key($monthly, array_flip(range(7, 12)))),
        ];
        return ['q' => $q, 's' => $s, 'year' => self::avg($q)];
    }

    public static function year(): int
    {
        return (int) Setting::get('year', date('Y'));
    }

    /** Bulan laporan yang sedang berjalan (bulan lalu) dalam tahun KPI. */
    public static function currentReportMonth(): int
    {
        $year = self::year();
        $now = now();
        if ($now->year < $year) {
            return 1;
        }
        if ($now->year > $year) {
            return 12;
        }
        return max(1, $now->month - 1);
    }

    public static function fmt(?float $n, int $dec = 0): string
    {
        if ($n === null) {
            return '–';
        }
        $dec = (abs($n - round($n)) > 0.001) ? max($dec, 1) : $dec;
        return number_format($n, $dec, ',', '.');
    }

    /** KPI aktif seorang staf yang dinilai pada bulan tertentu. */
    public static function assessedKpis(User $user, int $month): Collection
    {
        return Kpi::with('parts')->where('user_id', $user->id)->where('is_active', true)->orderBy('sort')->get()
            ->filter(fn (Kpi $k) => $k->isAssessedIn($month))->values();
    }
}

<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Hari kerja = Senin–Sabtu, tanpa Minggu dan tanggal merah/cuti bersama. */
class WorkingDays
{
    private static ?array $holidays = null;

    public static function isWorkingDay(CarbonInterface $date): bool
    {
        if ($date->isSunday()) {
            return false;
        }
        self::$holidays ??= Holiday::query()->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->all();
        return !in_array($date->toDateString(), self::$holidays, true);
    }

    /** Tanggal setelah menambah N hari kerja dari $start (start tidak dihitung). */
    public static function addWorkingDays(CarbonInterface $start, int $days): Carbon
    {
        $d = Carbon::parse($start)->startOfDay();
        $added = 0;
        while ($added < $days) {
            $d->addDay();
            if (self::isWorkingDay($d)) {
                $added++;
            }
        }
        return $d;
    }

    /** Jumlah hari kerja setelah $from sampai dengan $to. */
    public static function between(CarbonInterface $from, CarbonInterface $to): int
    {
        $d = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $count = 0;
        while ($d->lt($end)) {
            $d->addDay();
            if (self::isWorkingDay($d)) {
                $count++;
            }
        }
        return $count;
    }

    public static function flush(): void
    {
        self::$holidays = null;
    }
}

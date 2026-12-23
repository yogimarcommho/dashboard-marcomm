<?php

namespace App\Services;

use App\Models\DesignJob;
use App\Models\LogEntry;
use App\Models\Meeting;
use App\Models\StockUpload;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;

/** Menghitung angka realisasi dari isian Meja Kerja. null = belum ada data. */
class AutoFill
{
    public static function value(?string $source, User $user, int $year, int $month): ?float
    {
        if (!$source) {
            return null;
        }
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        [$kind, $arg] = array_pad(explode(':', $source, 2), 2, null);

        return match ($kind) {
            'log' => self::logCount($user, $arg, $start, $end),
            'review' => (float) LogEntry::where('user_id', $user->id)->where('type', 'review')
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])->get()
                ->filter(fn ($e) => $e->field('cabang') === $arg)->count(),
            'sla_rutin' => self::slaRutin($user, $start, $end),
            'aset_aman' => self::asetAman($user, $start, $end),
            'stok_senin' => self::stockMondays($user, $start, $end),
            'tugas' => self::systemTasks($user, $arg, $start, $end),
            'website' => self::website($user, $start, $end),
            'mom' => self::mom($start, $end),
            default => null,
        };
    }

    private static function entries(User $user, string $type, Carbon $start, Carbon $end)
    {
        return LogEntry::where('user_id', $user->id)->where('type', $type)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])->get();
    }

    private static function logCount(User $user, ?string $arg, Carbon $start, Carbon $end): ?float
    {
        return match ($arg) {
            'konten_tag', 'konten_pas' => (float) self::entries($user, 'konten', $start, $end)
                ->filter(fn ($e) => $e->field('tahap') === 'Tayang' && $e->field('akun') === ($arg === 'konten_tag' ? 'TAG' : 'PAS'))->count(),
            'lead_tag', 'lead_pas' => (float) self::entries($user, 'lead', $start, $end)
                ->filter(fn ($e) => $e->field('akun') === ($arg === 'lead_tag' ? 'TAG' : 'PAS'))->count(),
            'lead' => (float) self::entries($user, 'lead', $start, $end)->count(),
            'iklan' => (float) self::entries($user, 'iklan', $start, $end)->count(),
            default => null,
        };
    }

    private static function pct(int $ok, int $total): ?float
    {
        return $total > 0 ? round($ok / $total * 100, 1) : null;
    }

    /** % job rutin yang selesai di bulan itu dan tepat SLA. */
    private static function slaRutin(User $user, Carbon $start, Carbon $end): ?float
    {
        $jobs = DesignJob::where('assignee_id', $user->id)->where('sla_class', 'rutin')
            ->whereBetween('finished_at', [$start, $end])->get();
        return self::pct($jobs->filter(fn ($j) => $j->onTime())->count(), $jobs->count());
    }

    /** % aset berstatus Aman (kondisi terakhir tiap aset di bulan itu). */
    private static function asetAman(User $user, Carbon $start, Carbon $end): ?float
    {
        $latest = self::entries($user, 'aset', $start, $end)->sortBy('date')
            ->keyBy(fn ($e) => mb_strtolower($e->title . '|' . $e->field('cabang')));
        return self::pct($latest->filter(fn ($e) => $e->field('kondisi') === 'Aman')->count(), $latest->count());
    }

    /** % minggu (Senin di bulan itu, sampai hari ini) yang ada upload stok tersimpan pada minggu tersebut. */
    private static function stockMondays(User $user, Carbon $start, Carbon $end): ?float
    {
        $uploads = StockUpload::where('user_id', $user->id)->where('status', 'tersimpan')
            ->whereBetween('saved_at', [$start->copy()->subDays(6), $end->copy()->addDays(6)])->pluck('saved_at');
        $weeks = 0;
        $ok = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            if (!$d->isMonday() || $d->gt(today())) {
                continue;
            }
            $weeks++;
            $weekEnd = $d->copy()->addDays(6)->endOfDay();
            if ($uploads->contains(fn ($u) => Carbon::parse($u)->between($d, $weekEnd))) {
                $ok++;
            }
        }
        return self::pct($ok, $weeks);
    }

    /** % tugas sistem (restock/reorder) yang jatuh tempo di bulan itu dan selesai tepat waktu. */
    private static function systemTasks(User $user, ?string $prefix, Carbon $start, Carbon $end): ?float
    {
        $tasks = Task::where('assignee_id', $user->id)->where('kind', 'sistem')
            ->where('system_key', 'like', $prefix . ':%')->where('status', '!=', 'batal')
            ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])->get()
            ->filter(fn ($t) => $t->isDone() || $t->due_date->lt(today()));
        return self::pct($tasks->filter(fn ($t) => $t->onTime() === true)->count(), $tasks->count());
    }

    /** % perubahan materi yang tayang di website ≤ 7 hari. */
    private static function website(User $user, Carbon $start, Carbon $end): ?float
    {
        $rows = self::entries($user, 'website', $start, $end);
        $ok = $rows->filter(function ($e) {
            $t = $e->field('tayang');
            return $t && Carbon::parse($t)->lte($e->date->copy()->addDays(7));
        })->count();
        return self::pct($ok, $rows->count());
    }

    /** % MOM monthly meeting yang dibagikan ≤ H+7 hari kerja. */
    private static function mom(Carbon $start, Carbon $end): ?float
    {
        $meetings = Meeting::with('momTask')->whereBetween('date', [$start->toDateString(), $end->toDateString()])->get()
            ->filter(fn ($m) => $m->momTask && ($m->momTask->isDone() || $m->momTask->due_date?->lt(today())));
        return self::pct($meetings->filter(fn ($m) => $m->momTask->onTime() === true)->count(), $meetings->count());
    }
}

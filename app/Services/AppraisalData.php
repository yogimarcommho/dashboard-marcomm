<?php

namespace App\Services;

use App\Models\DesignJob;
use App\Models\Kpi;
use App\Models\Report;
use App\Models\Task;
use App\Models\User;

/** Mengumpulkan semua angka untuk penilaian akhir tahun seorang staf. */
class AppraisalData
{
    public static function build(User $user, int $year): array
    {
        $monthly = Scoring::monthlyScores($user, $year);
        $periods = Scoring::periodScores($monthly);

        $reports = Report::with(['items.kpi', 'items.part'])->where('user_id', $user->id)->where('year', $year)
            ->whereIn('status', ['submitted', 'approved', 'revision'])->get()->keyBy('month');

        // Peta pencapaian KPI × bulan
        $kpis = Kpi::where('user_id', $user->id)->orderBy('sort')->get();
        $heat = [];
        foreach ($reports as $m => $r) {
            foreach (Scoring::kpiAchievements($r) as $kpiId => $a) {
                $heat[$kpiId][$m] = round($a, 1);
            }
        }
        $rows = [];
        foreach ($kpis as $k) {
            $vals = $heat[$k->id] ?? [];
            if (!$vals && !$k->is_active) {
                continue;
            }
            $rows[] = ['kpi' => $k, 'months' => $vals, 'avg' => Scoring::avg($vals)];
        }

        $rated = array_values(array_filter($rows, fn ($r) => $r['avg'] !== null));
        usort($rated, fn ($a, $b) => $b['avg'] <=> $a['avg']);
        $strong = array_slice(array_filter($rated, fn ($r) => $r['avg'] >= 100), 0, 3);
        $weak = array_slice(array_reverse(array_filter($rated, fn ($r) => $r['avg'] < 90)), 0, 3);

        // Tugas & SLA sepanjang tahun
        $from = "$year-01-01";
        $to = "$year-12-31";
        $delegated = Task::where('assignee_id', $user->id)->where('kind', 'delegasi')->whereBetween('due_date', [$from, $to])->get()
            ->filter(fn ($t) => $t->isDone() || $t->isOverdue());
        $jobs = DesignJob::where('assignee_id', $user->id)->whereBetween('finished_at', ["$from 00:00:00", "$to 23:59:59"])->get();

        $submittedOnTime = 0;
        $submitDay = (int) \App\Models\Setting::get('submit_day', 5);
        foreach ($reports as $m => $r) {
            $deadline = \Carbon\Carbon::create($year, $m, 1)->addMonth()->day($submitDay)->endOfDay();
            if ($r->submitted_at && $r->submitted_at->lte($deadline)) {
                $submittedOnTime++;
            }
        }

        return [
            'monthly' => $monthly,
            'periods' => $periods,
            'heat' => $rows,
            'strong' => array_values($strong),
            'weak' => array_values($weak),
            'reportCount' => $reports->count(),
            'submittedOnTime' => $submittedOnTime,
            'delegated' => [
                'total' => $delegated->count(),
                'onTime' => $delegated->filter(fn ($t) => $t->onTime() === true)->count(),
            ],
            'personal' => Task::where('assignee_id', $user->id)->where('kind', 'pribadi')->whereNull('kpi_id')->whereBetween('created_at', ["$from 00:00:00", "$to 23:59:59"])->count(),
            'jobs' => ['total' => $jobs->count(), 'onTime' => $jobs->filter(fn ($j) => $j->onTime())->count()],
        ];
    }

    /** Saran teks kekuatan / area perbaikan dari data. */
    public static function suggestions(array $d): array
    {
        $fmt = fn ($r) => $r['kpi']->name . ' (rata-rata ' . Scoring::fmt($r['avg']) . '%)';
        return [
            'strengths' => $d['strong'] ? 'Konsisten di atas target: ' . implode('; ', array_map($fmt, $d['strong'])) . '.' : '',
            'improvements' => $d['weak'] ? 'Masih di bawah target: ' . implode('; ', array_map($fmt, $d['weak'])) . '.' : '',
        ];
    }
}

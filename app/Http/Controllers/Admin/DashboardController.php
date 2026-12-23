<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\User;
use App\Services\Scoring;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $year = Scoring::year();
        $month = max(1, min(12, (int) $request->query('bulan', Scoring::currentReportMonth())));
        $staff = User::staff()->get();
        $reports = Report::with('items.kpi')->where('year', $year)->where('month', $month)->get()->keyBy('user_id');

        $rows = [];
        $missing = [];
        foreach ($staff as $u) {
            $r = $reports[$u->id] ?? null;
            $done = $r && in_array($r->status, ['submitted', 'approved'], true);
            $rows[] = [
                'user' => $u,
                'report' => $r,
                'score' => $done ? $r->score : null,
            ];
            if (!$done) {
                if ($r) {
                    $names = $r->items->filter(fn ($i) => $i->actual === null || $i->status === 'revision')
                        ->map(fn ($i) => $i->kpi->name)->unique()->values()->all();
                } else {
                    $names = Scoring::assessedKpis($u, $month)->pluck('name')->all();
                }
                $missing[] = ['user' => $u, 'status' => $r ? $r->statusLabel() : 'Belum dibuat', 'kpis' => $names];
            }
        }
        usort($rows, fn ($a, $b) => ($b['score'] ?? -1) <=> ($a['score'] ?? -1));

        $scores = array_values(array_filter(array_column($rows, 'score'), fn ($s) => $s !== null));
        $trend = [];
        foreach (range(1, 12) as $m) {
            $vals = Report::where('year', $year)->where('month', $m)->whereIn('status', ['submitted', 'approved'])
                ->whereIn('user_id', $staff->pluck('id'))->pluck('score')->filter(fn ($s) => $s !== null)->all();
            $trend[$m] = $vals ? round(array_sum($vals) / count($vals), 1) : null;
        }

        return view('admin.dashboard', [
            'year' => $year,
            'month' => $month,
            'rows' => $rows,
            'missing' => $missing,
            'teamAvg' => $scores ? array_sum($scores) / count($scores) : null,
            'submittedCount' => count($scores),
            'staffCount' => $staff->count(),
            'waiting' => Report::where('year', $year)->where('status', 'submitted')->count(),
            'below80' => count(array_filter($scores, fn ($s) => round($s) < 80)),
            'trend' => $trend,
            'deadline' => \Carbon\Carbon::create($year, $month, 1)->addMonth()->day((int) \App\Models\Setting::get('submit_day', 5)),
        ]);
    }
}

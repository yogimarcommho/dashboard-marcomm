<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use App\Services\Scoring;
use Illuminate\Http\Request;

class PerformanceController extends Controller
{
    public function show(Request $request, ?User $user = null)
    {
        $me = $request->user();
        if ($user === null) {
            if ($me->isAdmin()) {
                $user = User::staff()->first();
                abort_if($user === null, 404, 'Belum ada staf.');
            } else {
                $user = $me;
            }
        }
        abort_if(!$me->isAdmin() && $user->id !== $me->id, 403);

        $year = Scoring::year();
        $monthly = Scoring::monthlyScores($user, $year);
        $periods = Scoring::periodScores($monthly);

        $month = (int) $request->query('bulan', Scoring::currentReportMonth());
        $month = max(1, min(12, $month));
        $report = Report::with(['items.kpi', 'items.part'])
            ->where(['user_id' => $user->id, 'year' => $year, 'month' => $month])->first();
        $achievements = $report ? Scoring::kpiAchievements($report) : [];

        return view('performance', [
            'user' => $user,
            'year' => $year,
            'month' => $month,
            'monthly' => $monthly,
            'periods' => $periods,
            'report' => $report,
            'achievements' => $achievements,
            'staffList' => $me->isAdmin() ? User::staff()->get() : collect(),
            'appraisal' => \App\Models\Appraisal::where(['user_id' => $user->id, 'year' => $year])->first(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\DesignJob;
use App\Models\Kpi;
use App\Models\LogEntry;
use App\Models\Meeting;
use App\Models\Report;
use App\Models\Souvenir;
use App\Models\SouvenirTypeChange;
use App\Models\StockUpload;
use App\Models\Task;
use App\Models\User;
use App\Services\AutoFill;
use App\Services\Scoring;
use App\Services\StockService;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        return $me->isAdmin() ? $this->admin($me) : $this->staff($me, $me);
    }

    /** Admin melihat Meja Kerja staf tertentu (lihat saja). */
    public function show(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_if($user->isAdmin(), 404);
        return $this->staff($user, $request->user());
    }

    private function sortTasks($tasks)
    {
        return $tasks->sortBy(fn ($t) => [$t->due_date ? 0 : 1, $t->due_date?->timestamp ?? PHP_INT_MAX, $t->priority === 'tinggi' ? 0 : 1, $t->id])->values();
    }

    private function staff(User $user, User $viewer)
    {
        $open = $this->sortTasks(Task::with('creator', 'kpi')->where('assignee_id', $user->id)->open()->get());
        $done = Task::with('creator')->where('assignee_id', $user->id)->whereIn('status', ['selesai', 'batal'])->latest('updated_at')->limit(5)->get();
        $year = Scoring::year();
        $month = (int) (now()->year == $year ? now()->month : Scoring::currentReportMonth());

        $types = config('worklog.types.' . $user->workspace, []);
        $logs = [];
        foreach ($types as $key => $cfg) {
            $logs[$key] = LogEntry::where('user_id', $user->id)->where('type', $key)
                ->where('date', '>=', now()->subDays(45)->toDateString())->orderByDesc('date')->orderByDesc('id')->limit(30)->get();
        }

        $auto = [];
        foreach (Kpi::with('parts')->where('user_id', $user->id)->where('is_active', true)->orderBy('sort')->get() as $kpi) {
            foreach ($kpi->parts->whereNotNull('auto_source') as $part) {
                $auto[] = ['kpi' => $kpi, 'part' => $part, 'value' => AutoFill::value($part->auto_source, $user, $year, $month), 'target' => $part->targetFor($month)];
            }
        }

        $jobs = $user->workspace === 'bowo'
            ? DesignJob::where('assignee_id', $user->id)->where(fn ($q) => $q->whereNull('finished_at')->orWhere('finished_at', '>=', now()->subDays(30)))->orderByRaw('finished_at is not null')->orderBy('deadline')->get()
            : collect();

        $stock = null;
        if ($user->workspace === 'rafi') {
            $latest = StockService::latest();
            $stock = [
                'latest' => $latest,
                'summary' => $latest ? collect(StockService::analyze($latest))->countBy('status') : collect(),
                'pending' => StockUpload::where('user_id', $user->id)->where('status', 'preview')->first(),
            ];
        }

        $report = Report::where(['user_id' => $user->id, 'year' => $year, 'month' => Scoring::currentReportMonth()])->first();

        return view('workspace.staff', [
            'user' => $user,
            'readonly' => $viewer->id !== $user->id,
            'open' => $open,
            'done' => $done,
            'types' => $types,
            'logs' => $logs,
            'auto' => $auto,
            'month' => $month,
            'jobs' => $jobs,
            'stock' => $stock,
            'report' => $report,
            'kpis' => Kpi::where('user_id', $user->id)->where('is_active', true)->orderBy('sort')->get(['id', 'name']),
        ]);
    }

    private function admin(User $me)
    {
        $staff = User::staff()->get();
        $mine = $this->sortTasks(Task::with('assignee')->where('assignee_id', $me->id)->open()->get());
        $delegated = Task::with(['assignee', 'updates.user'])->where('created_by', $me->id)->where('assignee_id', '!=', $me->id)
            ->where(fn ($q) => $q->open()->orWhere('updated_at', '>=', now()->subDays(14)))
            ->orderByRaw("case when status in ('selesai','batal') then 1 else 0 end")->orderBy('due_date')->limit(40)->get();

        $workload = [];
        foreach ($staff as $u) {
            $t = Task::where('assignee_id', $u->id)->open()->get();
            $workload[] = [
                'user' => $u,
                'kpi' => $t->where('kind', 'sistem')->count() + DesignJob::where('assignee_id', $u->id)->whereNull('finished_at')->count(),
                'delegasi' => $t->where('kind', 'delegasi')->count(),
                'pribadi' => $t->where('kind', 'pribadi')->count(),
                'late' => $t->filter->isOverdue()->count(),
            ];
        }

        return view('workspace.admin', [
            'me' => $me,
            'staff' => $staff,
            'mine' => $mine,
            'delegated' => $delegated,
            'workload' => $workload,
            'extensions' => Task::with('assignee')->where('ext_status', 'menunggu')->get(),
            'typeChanges' => SouvenirTypeChange::with('souvenir', 'requester')->where('status', 'menunggu')->get(),
            'noStandard' => Souvenir::where('type', 'rutin')->whereNull('branch_standard')->whereNull('global_standard')->get(),
            'approvalJobs' => DesignJob::with('assignee')->where('stage', 'approval')->get(),
            'waitingReports' => Report::where('status', 'submitted')->count(),
            'meetings' => Meeting::with('momTask.assignee')->orderByDesc('date')->limit(6)->get(),
            'momPic' => User::staff()->where('workspace', 'indah')->first() ?? $staff->first(),
            'kpisByUser' => Kpi::where('is_active', true)->orderBy('sort')->get(['id', 'user_id', 'name'])->groupBy('user_id'),
            'bowoIds' => $staff->where('workspace', 'bowo')->pluck('id')->all(),
            'branches' => config('worklog.branches'),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\ReportBuilder;
use App\Services\Scoring;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $year = Scoring::year();
        $status = $request->query('status', 'submitted');
        $query = Report::with('user')->where('year', $year)->where('status', '!=', 'draft');
        if ($status !== 'semua') {
            $query->where('status', $status);
        }
        return view('admin.review.index', [
            'reports' => $query->orderByDesc('month')->orderBy('submitted_at')->get(),
            'status' => $status,
            'counts' => Report::where('year', $year)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Report $report)
    {
        $report->load(['user', 'items.kpi', 'items.part', 'evidences']);
        return view('admin.review.show', [
            'report' => $report,
            'groups' => $report->items->sortBy(fn ($i) => [$i->kpi->sort, $i->part->sort])->groupBy('kpi_id'),
            'achievements' => Scoring::kpiAchievements($report),
            'score' => Scoring::reportScore($report),
        ]);
    }

    public function update(Request $request, Report $report)
    {
        abort_if($report->status === 'draft', 422, 'Laporan belum disubmit.');
        $data = $request->validate([
            'decision' => ['array'],
            'decision.*' => ['in:approved,revision'],
            'note' => ['array'],
            'note.*' => ['nullable', 'string', 'max:2000'],
            'review_note' => ['nullable', 'string', 'max:2000'],
            'approve_all' => ['nullable'],
        ]);

        $report->load('items');
        $anyRevision = false;
        foreach ($report->items as $item) {
            $decision = $request->filled('approve_all') ? 'approved' : ($data['decision'][$item->kpi_id] ?? $item->status);
            if ($decision === 'pending') {
                $decision = 'approved';
            }
            $item->status = $decision;
            $item->review_note = $data['note'][$item->kpi_id] ?? $item->review_note;
            $item->save();
            $anyRevision = $anyRevision || $decision === 'revision';
        }

        $report->status = $anyRevision ? 'revision' : 'approved';
        $report->review_note = $data['review_note'] ?? null;
        $report->reviewed_at = now();
        $report->save();
        ReportBuilder::recalc($report);

        return redirect()->route('admin.review.index')
            ->with('ok', $anyRevision ? "Laporan {$report->user->name} dikembalikan untuk revisi." : "Laporan {$report->user->name} disetujui.");
    }
}

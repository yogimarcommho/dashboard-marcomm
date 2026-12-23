<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ReportBuilder;
use App\Services\Scoring;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403, 'Admin tidak mengisi laporan KPI. Buka menu Review Laporan.');
        $year = Scoring::year();
        $reports = Report::where('user_id', $user->id)->where('year', $year)->get()->keyBy('month');

        return view('reports.index', [
            'year' => $year,
            'reports' => $reports,
            'current' => Scoring::currentReportMonth(),
        ]);
    }

    public function edit(Request $request, int $month)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        abort_unless($month >= 1 && $month <= 12, 404);

        $year = Scoring::year();
        $report = ReportBuilder::ensure($user, $year, $month);
        $achievements = Scoring::kpiAchievements($report);

        return view('reports.edit', [
            'year' => $year,
            'month' => $month,
            'report' => $report,
            'groups' => $report->items->sortBy(fn ($i) => [$i->kpi->sort, $i->part->sort])->groupBy('kpi_id'),
            'achievements' => $achievements,
            'score' => Scoring::reportScore($report),
        ]);
    }

    public function update(Request $request, int $month)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);
        $year = Scoring::year();
        $report = Report::where(['user_id' => $user->id, 'year' => $year, 'month' => $month])->firstOrFail();
        abort_unless($report->isEditable(), 403, 'Laporan sudah disubmit dan sedang direview.');

        $data = $request->validate([
            'items' => ['array'],
            'items.*.actual' => ['nullable', 'string', 'max:30'],
            'items.*.note' => ['nullable', 'string', 'max:2000'],
            'items.*.evidence_link' => ['nullable', 'string', 'max:500'],
            'action' => ['required', 'in:save,submit,autofill'],
            'files' => ['array'],
            'files.*' => ['array', 'max:10'],
            'files.*.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,xlsx,xls,csv,doc,docx,ppt,pptx,mp4'],
        ], [
            'files.*.*.max' => 'Ukuran file bukti maksimal 10 MB.',
            'files.*.*.mimes' => 'Format bukti harus gambar, PDF, Excel, Word, PowerPoint, atau MP4.',
        ]);

        $report->load('items');
        foreach ($report->items as $item) {
            $in = $data['items'][$item->id] ?? null;
            if ($in === null) {
                continue;
            }
            if ($report->status === 'revision' && $item->status === 'approved') {
                continue; // baris yang sudah disetujui tidak diubah
            }
            $item->actual = self::number($in['actual'] ?? null);
            $item->note = $in['note'] ?? null;
            $item->evidence_link = $in['evidence_link'] ?? null;
            if ($item->status === 'revision') {
                $item->status = 'pending';
            }
            $item->save();
        }

        $kpiIds = $report->items->pluck('kpi_id')->unique()->all();
        $uploaded = 0;
        foreach ($request->file('files', []) as $kpiId => $files) {
            if (!in_array((int) $kpiId, $kpiIds, true)) {
                continue;
            }
            foreach ((array) $files as $file) {
                EvidenceController::saveFile($report, (int) $kpiId, $file);
                $uploaded++;
            }
        }

        ReportBuilder::recalc($report);

        if ($data['action'] === 'autofill') {
            $n = ReportBuilder::refreshAuto($report);
            return back()->with('ok', $n ? "$n angka diperbarui dari Meja Kerja." : 'Belum ada data Meja Kerja untuk bulan ini.');
        }

        if ($data['action'] === 'submit') {
            $missing = $report->items()->whereNull('actual')->count();
            if ($missing > 0) {
                return back()->with('error', "Masih ada $missing angka realisasi yang kosong. Isi 0 jika memang tidak ada.");
            }
            $report->update(['status' => 'submitted', 'submitted_at' => now()]);
            return redirect()->route('reports.edit', $month)->with('ok', 'Laporan berhasil disubmit ke reviewer.');
        }

        return back()->with('ok', $uploaded ? "Draft tersimpan dan $uploaded file bukti terunggah." : 'Draft tersimpan.');
    }

    /** Terima angka format Indonesia (1.234,5) maupun 1234.5. */
    public static function number(?string $value): ?float
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $v = str_replace([' ', '%'], '', trim($value));
        if (str_contains($v, ',')) {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
            $v = str_replace('.', '', $v);
        }
        return is_numeric($v) ? (float) $v : null;
    }
}

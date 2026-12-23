<?php

namespace App\Http\Controllers;

use App\Models\Evidence;
use App\Models\Kpi;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EvidenceController extends Controller
{
    public function store(Request $request, Report $report, Kpi $kpi)
    {
        abort_unless($report->user_id === $request->user()->id, 403);
        abort_unless($report->isEditable(), 403, 'Laporan sudah disubmit.');
        abort_unless($kpi->user_id === $report->user_id, 404);

        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,xlsx,xls,csv,doc,docx,ppt,pptx,mp4'],
        ], [
            'files.*.max' => 'Ukuran file maksimal 10 MB.',
            'files.*.mimes' => 'Format file harus gambar, PDF, Excel, Word, PowerPoint, atau MP4.',
        ]);

        foreach ($request->file('files') as $file) {
            self::saveFile($report, $kpi->id, $file);
        }

        return back()->with('ok', 'Bukti berhasil diunggah.');
    }

    public static function saveFile(Report $report, int $kpiId, \Illuminate\Http\UploadedFile $file): Evidence
    {
        $path = $file->store("bukti/{$report->year}/{$report->month}/u{$report->user_id}", 'local');
        return Evidence::create([
            'report_id' => $report->id,
            'kpi_id' => $kpiId,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'size' => (int) $file->getSize(),
        ]);
    }

    public function show(Request $request, Evidence $evidence)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $evidence->report->user_id === $user->id, 403);
        abort_unless(Storage::disk('local')->exists($evidence->path), 404, 'File tidak ditemukan.');
        return Storage::disk('local')->download($evidence->path, $evidence->original_name);
    }

    public function destroy(Request $request, Evidence $evidence)
    {
        abort_unless($evidence->report->user_id === $request->user()->id, 403);
        abort_unless($evidence->report->isEditable(), 403);
        Storage::disk('local')->delete($evidence->path);
        $evidence->delete();
        return back()->with('ok', 'Bukti dihapus.');
    }
}

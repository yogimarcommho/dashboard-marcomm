<?php

namespace App\Http\Controllers;

use App\Models\DesignJob;
use App\Services\WorkingDays;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $q = DesignJob::with('assignee')->orderByRaw('finished_at is not null')->orderBy('deadline');
        if (!$me->isAdmin()) {
            $q->where('assignee_id', $me->id);
        }
        return view('workspace.jobs', ['jobs' => $q->limit(200)->get()]);
    }

    /** Bowo memindahkan tahap kerja. */
    public function stage(Request $request, DesignJob $job)
    {
        abort_unless($job->assignee_id === $request->user()->id, 403);
        abort_if($job->finished_at !== null, 422, 'Job sudah selesai.');
        $stage = $request->validate(['stage' => ['required', 'in:desain,approval,produksi,pemasangan']])['stage'];
        if ($stage === 'approval') {
            $job->approval_requested_at = now();
        }
        $job->stage = $stage;
        $job->save();
        return back()->with('ok', $stage === 'approval' ? 'Desain diajukan ke Marcomm untuk approval.' : 'Tahap diperbarui.');
    }

    /** Marcomm menyetujui atau minta revisi. Waktu tunggu approval > 2 hari kerja tidak dihitung ke Bowo. */
    public function review(Request $request, DesignJob $job)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($job->stage === 'approval', 422, 'Job ini tidak sedang menunggu approval.');
        $decision = $request->validate(['decision' => ['required', 'in:setuju,revisi']])['decision'];
        if ($job->approval_requested_at) {
            $wait = WorkingDays::between($job->approval_requested_at, now());
            $job->approval_wait_days += max(0, $wait - 2);
        }
        $job->approval_requested_at = null;
        if ($decision === 'revisi') {
            $job->revisions += 1;
            $job->stage = 'revisi';
        } else {
            $job->stage = 'produksi';
        }
        $job->save();
        return back()->with('ok', $decision === 'revisi' ? 'Diminta revisi.' : 'Desain disetujui, lanjut produksi.');
    }

    /** Foto implementasi = tanggal selesai SLA. */
    public function finish(Request $request, DesignJob $job)
    {
        abort_unless($job->assignee_id === $request->user()->id, 403);
        $request->validate(['photo' => ['required', 'image', 'max:10240']], ['photo.required' => 'Pilih foto implementasi.', 'photo.image' => 'File harus berupa foto.']);
        $f = $request->file('photo');
        $job->update([
            'photo_path' => $f->store('implementasi', 'local'),
            'photo_name' => mb_substr($f->getClientOriginalName(), 0, 190),
            'finished_at' => now(),
            'stage' => 'selesai',
        ]);
        return back()->with('ok', $job->onTime() ? 'Foto terunggah. Job selesai tepat SLA.' : 'Foto terunggah. Job selesai, melewati SLA.');
    }

    public function file(Request $request, DesignJob $job, string $kind)
    {
        $me = $request->user();
        abort_unless($me->isAdmin() || $job->assignee_id === $me->id, 403);
        [$path, $name] = $kind === 'foto' ? [$job->photo_path, $job->photo_name] : [$job->brief_path, $job->brief_name];
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path, $name);
    }

    public function destroy(Request $request, DesignJob $job)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $job->delete();
        return back()->with('ok', 'Job dihapus.');
    }
}

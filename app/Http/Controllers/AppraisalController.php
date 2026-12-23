<?php

namespace App\Http\Controllers;

use App\Models\Appraisal;
use App\Models\User;
use App\Services\AppraisalData;
use App\Services\Scoring;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppraisalController extends Controller
{
    private function record(User $user, int $year, array $data): Appraisal
    {
        $a = Appraisal::firstOrNew(['user_id' => $user->id, 'year' => $year]);
        if (!$a->isFinal()) {
            // nilai sistem selalu mengikuti data terbaru selama belum final
            $a->system_score = $data['periods']['year'];
            $a->system_grade = $data['periods']['year'] === null ? null : Scoring::grade($data['periods']['year']);
            if ($a->exists && $a->isDirty(['system_score', 'system_grade'])) {
                $a->save();
            }
        }
        return $a;
    }

    public function index()
    {
        $year = Scoring::year();
        $rows = [];
        foreach (User::staff()->get() as $u) {
            $monthly = Scoring::monthlyScores($u, $year);
            $p = Scoring::periodScores($monthly);
            $rows[] = ['user' => $u, 'periods' => $p, 'appraisal' => Appraisal::where(['user_id' => $u->id, 'year' => $year])->first()];
        }
        return view('appraisal.index', ['year' => $year, 'rows' => $rows]);
    }

    public function show(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $year = Scoring::year();
        $data = AppraisalData::build($user, $year);
        $appraisal = $this->record($user, $year, $data);
        return view('appraisal.show', [
            'user' => $user, 'year' => $year, 'd' => $data, 'a' => $appraisal,
            'suggest' => AppraisalData::suggestions($data),
            'staff' => User::staff()->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);
        $year = Scoring::year();
        $grades = array_keys(Scoring::gradeScale());
        $data = $request->validate([
            'final_grade' => ['nullable', Rule::in($grades)],
            'recommendation' => ['nullable', Rule::in(Appraisal::RECOMMENDATIONS)],
            'strengths' => ['nullable', 'string', 'max:3000'],
            'improvements' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'action' => ['required', 'in:save,final,reopen'],
        ]);

        $d = AppraisalData::build($user, $year);
        $a = $this->record($user, $year, $d);

        if ($data['action'] === 'reopen') {
            $a->status = 'draft';
            $a->finalized_at = null;
            $a->save();
            return back()->with('ok', 'Penilaian dibuka lagi untuk diubah.');
        }
        if ($a->isFinal()) {
            return back()->with('error', 'Penilaian sudah final. Buka lagi dulu kalau ingin mengubah.');
        }

        $a->fill([
            'final_grade' => ($data['final_grade'] ?? null) ?: null,
            'recommendation' => $data['recommendation'] ?? null,
            'strengths' => $data['strengths'] ?? null,
            'improvements' => $data['improvements'] ?? null,
            'notes' => $data['notes'] ?? null,
            'decided_by' => $request->user()->id,
        ]);
        $a->system_score = $d['periods']['year'];
        $a->system_grade = $d['periods']['year'] === null ? null : Scoring::grade($d['periods']['year']);

        if ($data['action'] === 'final') {
            if (!$a->grade()) {
                return back()->withInput()->with('error', 'Belum ada nilai. Pilih nilai akhir atau tunggu ada laporan yang disubmit.');
            }
            if (!$a->recommendation) {
                return back()->withInput()->with('error', 'Pilih rekomendasi sebelum menetapkan penilaian final.');
            }
            $a->status = 'final';
            $a->finalized_at = now();
        }
        $a->save();

        return back()->with('ok', $data['action'] === 'final' ? "Penilaian {$user->name} ditetapkan final. {$user->name} sekarang bisa melihatnya di Performa Saya." : 'Draft penilaian tersimpan.');
    }

    public function pdf(Request $request, User $user)
    {
        $me = $request->user();
        $year = Scoring::year();
        $a = Appraisal::where(['user_id' => $user->id, 'year' => $year])->first();
        abort_unless($me->isAdmin() || ($me->id === $user->id && $a?->isFinal()), 403);
        abort_if($user->isAdmin(), 404);

        $d = AppraisalData::build($user, $year);
        $a ??= $this->record($user, $year, $d);
        $pdf = Pdf::loadView('appraisal.pdf', ['user' => $user, 'year' => $year, 'd' => $d, 'a' => $a])->setPaper('a4', 'portrait');
        return $pdf->download('Penilaian ' . $year . ' - ' . preg_replace('/[^A-Za-z0-9 ]/', '', $user->name) . '.pdf');
    }
}

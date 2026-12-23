<?php

namespace App\Http\Controllers;

use App\Models\Souvenir;
use App\Models\SouvenirStandard;
use App\Models\SouvenirTypeChange;
use App\Models\StockUpload;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockController extends Controller
{
    private function allowed(Request $r): void
    {
        abort_unless($r->user()->isAdmin() || $r->user()->workspace === 'rafi', 403, 'Halaman stok souvenir untuk Rafi dan admin.');
    }

    public function index(Request $request)
    {
        $this->allowed($request);
        $latest = StockService::latest();
        $preview = StockUpload::with('rows.souvenir.standards')->where('user_id', $request->user()->id)->where('status', 'preview')->first();
        return view('stock.index', [
            'latest' => $latest,
            'analysis' => $latest ? StockService::analyze($latest) : [],
            'preview' => $preview,
            'previewAnalysis' => $preview ? StockService::analyze($preview) : [],
            'newCodes' => $preview ? StockService::newCodes($preview) : collect(),
            'missing' => $preview ? StockService::seasonalMissing($preview) : collect(),
            'souvenirs' => Souvenir::with('standards')->orderByRaw("case type when 'rutin' then 0 when 'seasonal' then 1 else 2 end")->orderBy('name')->get(),
            'uploads' => StockUpload::with('user')->where('status', 'tersimpan')->latest('saved_at')->limit(8)->get(),
            'pendingChanges' => SouvenirTypeChange::where('status', 'menunggu')->pluck('souvenir_id')->all(),
            'branches' => config('worklog.branches'),
        ]);
    }

    public function upload(Request $request)
    {
        $this->allowed($request);
        $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv,txt']], ['file.mimes' => 'File harus .xlsx, .xls, atau .csv.']);
        try {
            StockService::import($request->file('file'), $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('stock.index')->with('ok', 'File terbaca. Cek pratinjau di bawah, lalu simpan.');
    }

    public function confirm(Request $request, StockUpload $upload)
    {
        $this->allowed($request);
        abort_unless($upload->user_id === $request->user()->id && $upload->status === 'preview', 404);
        $data = $request->validate(['types' => ['array'], 'types.*' => ['in:rutin,seasonal']]);
        $r = StockService::confirm($upload, $data['types'] ?? [], $request->user());
        $msg = 'Stok tersimpan.';
        if ($r['restock'] || $r['reorder']) {
            $msg .= " {$r['restock']} tugas restock dan {$r['reorder']} tugas reorder masuk ke Meja Kerja (batas 3 hari kerja).";
        }
        if ($r['archived']) {
            $msg .= " {$r['archived']} item seasonal habis dan diarsipkan.";
        }
        return redirect()->route('stock.index')->with('ok', $msg);
    }

    public function cancel(Request $request, StockUpload $upload)
    {
        $this->allowed($request);
        abort_unless($upload->user_id === $request->user()->id && $upload->status === 'preview', 404);
        $upload->delete();
        return redirect()->route('stock.index')->with('ok', 'Pratinjau dibatalkan.');
    }

    /** Admin: ubah stok standar & jenis langsung. */
    public function updateSouvenir(Request $request, Souvenir $souvenir)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'category' => ['nullable', 'string', 'max:60'],
            'type' => ['required', 'in:rutin,seasonal,arsip'],
            'branch_standard' => ['nullable', 'integer', 'min:1'],
            'global_standard' => ['nullable', 'integer', 'min:1'],
            'overrides' => ['array'],
            'overrides.*' => ['nullable', 'integer', 'min:1'],
        ]);
        if ($data['type'] === 'rutin' && empty($data['branch_standard']) && empty($data['global_standard'])) {
            return back()->with('error', 'Item rutin wajib punya stok standar (cabang atau gudang).');
        }
        DB::transaction(function () use ($souvenir, $data, $request) {
            if ($data['type'] !== $souvenir->type) {
                SouvenirTypeChange::create(['souvenir_id' => $souvenir->id, 'from_type' => $souvenir->type, 'to_type' => $data['type'],
                    'reason' => 'Diubah langsung oleh admin', 'requested_by' => $request->user()->id, 'decided_by' => $request->user()->id, 'status' => 'disetujui']);
                StockService::applyType($souvenir, $data['type']);
            }
            $souvenir->update(['name' => $data['name'], 'category' => $data['category'] ?? null,
                'branch_standard' => $data['branch_standard'] ?? null, 'global_standard' => $data['global_standard'] ?? null]);
            foreach ($data['overrides'] ?? [] as $branch => $value) {
                if ($value) {
                    SouvenirStandard::updateOrCreate(['souvenir_id' => $souvenir->id, 'branch' => $branch], ['standard' => $value]);
                } else {
                    SouvenirStandard::where(['souvenir_id' => $souvenir->id, 'branch' => $branch])->delete();
                }
            }
        });
        return back()->with('ok', "Souvenir {$souvenir->code} diperbarui.");
    }

    /** Rafi: ajukan perubahan jenis (rutin ↔ seasonal). Berlaku setelah disetujui. */
    public function requestType(Request $request, Souvenir $souvenir)
    {
        $this->allowed($request);
        $data = $request->validate(['to_type' => ['required', 'in:rutin,seasonal'], 'reason' => ['required', 'string', 'max:190']], [], ['reason' => 'alasan']);
        if ($data['to_type'] === $souvenir->type) {
            return back()->with('error', 'Jenisnya sudah ' . $data['to_type'] . '.');
        }
        SouvenirTypeChange::where('souvenir_id', $souvenir->id)->where('status', 'menunggu')->delete();
        SouvenirTypeChange::create(['souvenir_id' => $souvenir->id, 'from_type' => $souvenir->type, 'to_type' => $data['to_type'],
            'reason' => $data['reason'], 'requested_by' => $request->user()->id, 'status' => 'menunggu']);
        return back()->with('ok', 'Pengajuan perubahan jenis terkirim ke Marcomm.');
    }

    public function decideType(Request $request, SouvenirTypeChange $change)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['decision' => ['required', 'in:setuju,tolak'], 'branch_standard' => ['nullable', 'integer', 'min:1'], 'global_standard' => ['nullable', 'integer', 'min:1']]);
        if ($change->status !== 'menunggu') {
            return back();
        }
        $s = $change->souvenir;
        if ($data['decision'] === 'setuju') {
            if ($change->to_type === 'rutin') {
                $bs = $data['branch_standard'] ?? $s->branch_standard;
                $gs = $data['global_standard'] ?? $s->global_standard;
                if (!$bs && !$gs) {
                    return back()->with('error', "Isi stok standar untuk {$s->name} sebelum dijadikan rutin.");
                }
                $s->update(['branch_standard' => $bs, 'global_standard' => $gs]);
            }
            StockService::applyType($s, $change->to_type);
        }
        $change->update(['status' => $data['decision'] === 'setuju' ? 'disetujui' : 'ditolak', 'decided_by' => $request->user()->id]);
        return back()->with('ok', $data['decision'] === 'setuju' ? "{$s->name} sekarang " . $change->to_type . ', berlaku mulai hari ini.' : 'Pengajuan ditolak.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\Kpi;
use App\Models\KpiPart;
use App\Models\Setting;
use App\Models\User;
use App\Services\WorkingDays;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MasterController extends Controller
{
    public function index()
    {
        return view('admin.master.index', [
            'users' => User::withCount('kpis')->with('kpis')->orderBy('sort')->get(),
            'holidays' => Holiday::orderBy('date')->get(),
            'settings' => [
                'year' => Setting::get('year'),
                'submit_day' => Setting::get('submit_day'),
                'review_day' => Setting::get('review_day'),
                'achievement_cap' => Setting::get('achievement_cap'),
                'grade_scale' => Setting::get('grade_scale'),
            ],
        ]);
    }

    public function kpis(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $kpis = Kpi::with('parts')->where('user_id', $user->id)->orderBy('sort')->get();
        return view('admin.master.kpis', [
            'user' => $user,
            'kpis' => $kpis,
            'total' => $kpis->where('is_active', true)->sum('weight'),
        ]);
    }

    public function storeKpi(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_text' => ['nullable', 'string', 'max:190'],
            'part_label' => ['required', 'string', 'max:190'],
            'part_target' => ['required', 'numeric'],
            'part_unit' => ['nullable', 'string', 'max:30'],
            'part_direction' => ['required', 'in:higher,lower'],
        ]);
        DB::transaction(function () use ($data, $user) {
            $kpi = Kpi::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'weight' => $data['weight'],
                'target_text' => $data['target_text'] ?? null,
                'sort' => (int) Kpi::where('user_id', $user->id)->max('sort') + 1,
            ]);
            $kpi->parts()->create([
                'label' => $data['part_label'], 'unit' => $data['part_unit'] ?? null,
                'target' => $data['part_target'], 'direction' => $data['part_direction'], 'share' => 1, 'sort' => 1,
            ]);
        });
        return back()->with('ok', 'KPI baru ditambahkan.');
    }

    public function updateKpi(Request $request, Kpi $kpi)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_text' => ['nullable', 'string', 'max:190'],
            'measure_text' => ['nullable', 'string', 'max:190'],
            'months' => ['required', 'array', 'min:1'],
            'months.*' => ['integer', 'between:1,12'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable'],
            'parts' => ['array'],
            'parts.*.label' => ['required', 'string', 'max:190'],
            'parts.*.unit' => ['nullable', 'string', 'max:30'],
            'parts.*.target' => ['required', 'numeric'],
            'parts.*.direction' => ['required', 'in:higher,lower'],
            'parts.*.share' => ['required', 'numeric', 'min:0'],
            'parts.*.target_overrides' => ['nullable', 'string', 'max:190', 'regex:/^(\s*\d{1,2}(-\d{1,2})?\s*:\s*-?\d+([.,]\d+)?\s*;?)*$/'],
            'parts.*.delete' => ['nullable'],
            'new_part.label' => ['nullable', 'string', 'max:190'],
            'new_part.target' => ['nullable', 'numeric', 'required_with:new_part.label'],
            'new_part.unit' => ['nullable', 'string', 'max:30'],
            'new_part.direction' => ['nullable', 'in:higher,lower'],
            'new_part.share' => ['nullable', 'numeric', 'min:0'],
        ], [
            'parts.*.target_overrides.regex' => 'Format target khusus salah. Contoh: 4-12:9 atau 7:10;8:12',
            'months.required' => 'Pilih minimal satu bulan penilaian.',
        ]);

        DB::transaction(function () use ($kpi, $data, $request) {
            $months = array_map('intval', $data['months']);
            sort($months);
            $kpi->update([
                'name' => $data['name'],
                'weight' => $data['weight'],
                'target_text' => $data['target_text'] ?? null,
                'measure_text' => $data['measure_text'] ?? null,
                'months' => implode(',', array_unique($months)),
                'sort' => $data['sort'] ?? $kpi->sort,
                'is_active' => $request->boolean('is_active'),
            ]);
            foreach ($data['parts'] ?? [] as $id => $p) {
                $part = KpiPart::where('kpi_id', $kpi->id)->find($id);
                if (!$part) {
                    continue;
                }
                if (!empty($p['delete']) && $kpi->parts()->count() > 1) {
                    $part->delete();
                    continue;
                }
                $part->update([
                    'label' => $p['label'], 'unit' => $p['unit'] ?? null, 'target' => $p['target'],
                    'direction' => $p['direction'], 'share' => $p['share'],
                    'target_overrides' => isset($p['target_overrides']) ? str_replace(' ', '', $p['target_overrides']) : null,
                ]);
            }
            if (!empty($data['new_part']['label'])) {
                $kpi->parts()->create([
                    'label' => $data['new_part']['label'],
                    'unit' => $data['new_part']['unit'] ?? null,
                    'target' => $data['new_part']['target'],
                    'direction' => $data['new_part']['direction'] ?? 'higher',
                    'share' => $data['new_part']['share'] ?? 1,
                    'sort' => (int) $kpi->parts()->max('sort') + 1,
                ]);
            }
        });

        return redirect()->route('admin.master.kpis', $kpi->user_id)->with('ok', "KPI \"{$kpi->name}\" diperbarui. Berlaku untuk laporan yang masih draft/revisi.");
    }

    public function destroyKpi(Kpi $kpi)
    {
        $userId = $kpi->user_id;
        if ($kpi->hasReports()) {
            $kpi->update(['is_active' => false]);
            return redirect()->route('admin.master.kpis', $userId)->with('ok', 'KPI sudah dipakai di laporan, jadi dinonaktifkan (riwayat tetap aman).');
        }
        $kpi->delete();
        return redirect()->route('admin.master.kpis', $userId)->with('ok', 'KPI dihapus.');
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2100'],
            'submit_day' => ['required', 'integer', 'between:1,28'],
            'review_day' => ['required', 'integer', 'between:1,28'],
            'achievement_cap' => ['required', 'integer', 'between:100,200'],
            'grade_scale' => ['required', 'string', 'max:190', 'regex:/^\s*[A-Za-z][A-Za-z+\-]?\s*:\s*\d+(\s*,\s*[A-Za-z][A-Za-z+\-]?\s*:\s*\d+)*\s*$/'],
        ], ['grade_scale.regex' => 'Format skala nilai salah. Contoh: A+:110,A:100,B:90,B-:80,C:70,D:0']);
        foreach ($data as $k => $v) {
            Setting::put($k, is_string($v) ? str_replace(' ', '', $v) : (string) $v);
        }
        return back()->with('ok', 'Pengaturan disimpan.');
    }

    public function storeHoliday(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:190'],
        ], ['date.unique' => 'Tanggal ini sudah ada di daftar.']);
        Holiday::create($data);
        WorkingDays::flush();
        return back()->with('ok', 'Tanggal merah ditambahkan.');
    }

    public function destroyHoliday(Holiday $holiday)
    {
        $holiday->delete();
        WorkingDays::flush();
        return back()->with('ok', 'Tanggal merah dihapus.');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'position' => ['nullable', 'string', 'max:190'],
            'role' => ['required', 'in:admin,staff'],
            'password' => ['required', 'string', 'min:8'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        $data['sort'] = (int) User::max('sort') + 1;
        $data['color'] = $data['color'] ?? '#6B7280';
        User::create($data);
        return back()->with('ok', 'Pengguna ditambahkan.');
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'position' => ['nullable', 'string', 'max:190'],
            'role' => ['required', 'in:admin,staff'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['nullable'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);
        if ($user->id === $request->user()->id && ($data['role'] !== 'admin' || !$request->boolean('is_active'))) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan atau menurunkan peran akun Anda sendiri.');
        }
        $data['is_active'] = $request->boolean('is_active');
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);
        return back()->with('ok', "Data {$user->name} diperbarui.");
    }
}

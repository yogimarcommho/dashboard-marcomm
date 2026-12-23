<?php

namespace App\Services;

use App\Models\Souvenir;
use App\Models\SouvenirTypeChange;
use App\Models\StockRow;
use App\Models\StockUpload;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class StockService
{
    public const RESTOCK_PCT = 30;
    public const REORDER_PCT = 40;
    public const HO = 'Gudang HO';

    /** Baca file Excel/CSV kolom: Cabang, Kode Items, Nama Items, Kategori, Stok Items. */
    public static function import(UploadedFile $file, User $user): StockUpload
    {
        try {
            $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        } catch (\Throwable $e) {
            throw new RuntimeException('File tidak bisa dibaca. Pastikan formatnya .xlsx, .xls, atau .csv.');
        }
        $data = $sheet->toArray(null, true, false, false);

        $map = null;
        $headerRow = null;
        foreach (array_slice($data, 0, 10, true) as $i => $row) {
            $m = self::headerMap($row);
            if (isset($m['kode'], $m['stok'], $m['cabang'])) {
                $map = $m;
                $headerRow = $i;
                break;
            }
        }
        if ($map === null) {
            throw new RuntimeException('Judul kolom tidak ditemukan. Baris judul harus berisi: Cabang, Kode Items, Nama Items, Kategori, Stok Items.');
        }

        $rows = [];
        foreach (array_slice($data, $headerRow + 1) as $row) {
            $code = trim((string) ($row[$map['kode']] ?? ''));
            if ($code === '') {
                continue;
            }
            $qtyRaw = $row[$map['stok']] ?? 0;
            $qty = is_numeric($qtyRaw) ? (int) round((float) $qtyRaw) : (int) preg_replace('/[^\d-]/', '', (string) $qtyRaw);
            $rows[] = [
                'branch' => self::normalizeBranch((string) ($row[$map['cabang']] ?? '')),
                'code' => mb_substr($code, 0, 60),
                'name' => mb_substr(trim((string) ($row[$map['nama']] ?? $code)), 0, 190) ?: $code,
                'category' => isset($map['kategori']) ? mb_substr(trim((string) ($row[$map['kategori']] ?? '')), 0, 60) : null,
                'qty' => $qty,
            ];
        }
        if (!$rows) {
            throw new RuntimeException('File tidak berisi baris stok.');
        }
        if (count($rows) > 5000) {
            throw new RuntimeException('Maksimal 5.000 baris per file.');
        }

        return DB::transaction(function () use ($rows, $file, $user) {
            StockUpload::where('user_id', $user->id)->where('status', 'preview')->delete();
            $upload = StockUpload::create(['user_id' => $user->id, 'filename' => mb_substr($file->getClientOriginalName(), 0, 190)]);
            $souvenirs = Souvenir::whereIn('code', array_column($rows, 'code'))->pluck('id', 'code');
            foreach ($rows as $r) {
                $r['stock_upload_id'] = $upload->id;
                $r['souvenir_id'] = $souvenirs[$r['code']] ?? null;
                StockRow::create($r);
            }
            return $upload;
        });
    }

    private static function headerMap(array $row): array
    {
        $map = [];
        foreach ($row as $i => $cell) {
            $h = Str::lower(trim((string) $cell));
            if ($h === '') {
                continue;
            }
            if (str_contains($h, 'cabang')) { $map['cabang'] ??= $i; }
            elseif (str_contains($h, 'kode')) { $map['kode'] ??= $i; }
            elseif (str_contains($h, 'nama')) { $map['nama'] ??= $i; }
            elseif (str_contains($h, 'kategori')) { $map['kategori'] ??= $i; }
            elseif (str_contains($h, 'stok') || str_contains($h, 'qty') || str_contains($h, 'jumlah')) { $map['stok'] ??= $i; }
        }
        return $map;
    }

    public static function normalizeBranch(string $branch): string
    {
        $b = trim(preg_replace('/\s+/', ' ', $branch));
        foreach (config('worklog.stock_branches') as $known) {
            if (strcasecmp($b, $known) === 0) {
                return $known;
            }
        }
        $l = Str::lower($b);
        if (str_contains($l, 'gudang') || $l === 'ho' || str_contains($l, 'pusat')) {
            return self::HO;
        }
        if (str_contains($l, 'linggau')) { return 'Lubuk Linggau'; }
        if (str_contains($l, 'enim')) { return 'Muara Enim'; }
        return mb_substr($b, 0, 60) ?: '(tanpa cabang)';
    }

    /**
     * Status tiap baris: baru | seasonal | arsip | tanpa_standar | restock | reorder | aman
     * @return array<int, array{row: StockRow, status: string, pct: float|null, standard: int|null}>
     */
    public static function analyze(StockUpload $upload): array
    {
        $upload->loadMissing('rows.souvenir.standards');
        $out = [];
        foreach ($upload->rows as $row) {
            $s = $row->souvenir;
            $standard = null;
            $pct = null;
            if (!$s) {
                $status = 'baru';
            } elseif ($s->type !== 'rutin') {
                $status = $s->type;
            } else {
                $standard = $s->standardFor($row->branch);
                if (!$standard) {
                    $status = 'tanpa_standar';
                } else {
                    $pct = round($row->qty / $standard * 100, 1);
                    $isHo = $row->branch === self::HO;
                    $status = $isHo ? ($pct <= self::REORDER_PCT ? 'reorder' : 'aman') : ($pct <= self::RESTOCK_PCT ? 'restock' : 'aman');
                }
            }
            $out[] = ['row' => $row, 'status' => $status, 'pct' => $pct, 'standard' => $standard];
        }
        $order = ['baru' => 0, 'restock' => 1, 'reorder' => 2, 'tanpa_standar' => 3, 'aman' => 4, 'seasonal' => 5, 'arsip' => 6];
        usort($out, fn ($a, $b) => [$order[$a['status']], $a['row']->name] <=> [$order[$b['status']], $b['row']->name]);
        return $out;
    }

    /** Item seasonal yang tidak muncul lagi di file → dianggap habis dan diarsipkan saat disimpan. */
    public static function seasonalMissing(StockUpload $upload): Collection
    {
        $codes = $upload->rows->pluck('code')->unique()->all();
        return Souvenir::where('type', 'seasonal')->whereNotIn('code', $codes ?: [''])->orderBy('name')->get();
    }

    public static function newCodes(StockUpload $upload): Collection
    {
        return $upload->rows->whereNull('souvenir_id')->unique('code')->values();
    }

    /**
     * Simpan upload. $newTypes: code => rutin|seasonal untuk item baru.
     * @return array{restock: int, reorder: int, archived: int}
     */
    public static function confirm(StockUpload $upload, array $newTypes, User $user): array
    {
        return DB::transaction(function () use ($upload, $newTypes, $user) {
            $upload->load('rows');
            foreach (self::newCodes($upload) as $row) {
                $type = ($newTypes[$row->code] ?? 'seasonal') === 'rutin' ? 'rutin' : 'seasonal';
                $s = Souvenir::firstOrCreate(['code' => $row->code], ['name' => $row->name, 'category' => $row->category, 'type' => $type]);
                StockRow::where('stock_upload_id', $upload->id)->where('code', $row->code)->update(['souvenir_id' => $s->id]);
            }

            $archived = 0;
            foreach (self::seasonalMissing($upload) as $s) {
                SouvenirTypeChange::create([
                    'souvenir_id' => $s->id, 'from_type' => 'seasonal', 'to_type' => 'arsip',
                    'reason' => 'Tidak ada lagi di file stok (habis).', 'requested_by' => $user->id, 'decided_by' => $user->id, 'status' => 'otomatis',
                ]);
                $s->update(['type' => 'arsip']);
                $archived++;
            }

            $upload->update(['status' => 'tersimpan', 'saved_at' => now()]);
            $upload->load('rows.souvenir.standards');

            $restock = 0;
            $reorder = 0;
            $due = WorkingDays::addWorkingDays(today(), 3)->toDateString();
            foreach (self::analyze($upload) as $a) {
                if (!in_array($a['status'], ['restock', 'reorder'], true)) {
                    continue;
                }
                $row = $a['row'];
                $prefix = $a['status'] === 'restock'
                    ? 'restock:' . $row->souvenir_id . ':' . Str::slug($row->branch)
                    : 'reorder:' . $row->souvenir_id;
                $exists = Task::where('system_key', 'like', $prefix . ':%')->open()->exists();
                if ($exists) {
                    continue;
                }
                Task::create([
                    'assignee_id' => $upload->user_id,
                    'created_by' => $upload->user_id,
                    'title' => $a['status'] === 'restock'
                        ? "Kirim restock {$row->name} ke {$row->branch} (stok {$row->qty}/{$a['standard']})"
                        : "Ajukan reorder {$row->name} ke vendor (stok gudang {$row->qty}/{$a['standard']})",
                    'notes' => 'Dibuat otomatis dari upload stok ' . $upload->saved_at->format('d/m/Y') . '. Batas 3 hari kerja.',
                    'due_date' => $due,
                    'kind' => 'sistem',
                    'priority' => 'tinggi',
                    'system_key' => $prefix . ':' . $upload->id,
                ]);
                $a['status'] === 'restock' ? $restock++ : $reorder++;
            }

            return ['restock' => $restock, 'reorder' => $reorder, 'archived' => $archived];
        });
    }

    /** Terapkan perubahan jenis souvenir (berlaku mulai sekarang). */
    public static function applyType(Souvenir $s, string $to): void
    {
        if ($to !== 'rutin') {
            // tugas restock/reorder yang masih terbuka ditutup, tidak dihitung gagal
            $tasks = Task::where(function ($q) use ($s) {
                $q->where('system_key', 'like', 'restock:' . $s->id . ':%')->orWhere('system_key', 'like', 'reorder:' . $s->id . ':%');
            })->open()->get();
            foreach ($tasks as $t) {
                $t->update(['status' => 'batal', 'notes' => trim(($t->notes ?? '') . " Ditutup: souvenir diubah ke $to.")]);
            }
        }
        $s->update(['type' => $to]);
    }

    /** Stok terakhir per souvenir & cabang dari upload tersimpan terbaru. */
    public static function latest(): ?StockUpload
    {
        return StockUpload::where('status', 'tersimpan')->latest('saved_at')->latest('id')->first();
    }
}

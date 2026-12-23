<?php

namespace App\Http\Controllers;

use App\Models\LogEntry;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function store(Request $request, string $type)
    {
        $me = $request->user();
        $cfg = config("worklog.types.{$me->workspace}.{$type}");
        abort_unless($cfg, 404);

        $rules = ['title' => ['required', 'string', 'max:190'], 'date' => ['required', 'date']];
        foreach ($cfg['fields'] as $key => $f) {
            $rules["data.$key"] = match ($f[1]) {
                'number' => ['nullable', 'numeric', 'min:0'],
                'date' => ['nullable', 'date'],
                'select' => ['nullable', 'in:' . implode(',', $f[2])],
                'url' => ['nullable', 'string', 'max:500'],
                default => ['nullable', 'string', 'max:190'],
            };
        }
        $data = $request->validate($rules, [], ['title' => mb_strtolower($cfg['title']), 'date' => 'tanggal']);

        LogEntry::create([
            'user_id' => $me->id,
            'type' => $type,
            'date' => $data['date'],
            'title' => $data['title'],
            'data' => array_intersect_key($data['data'] ?? [], $cfg['fields']),
        ]);
        return back()->with('ok', $cfg['label'] . ': tersimpan.');
    }

    public function update(Request $request, LogEntry $entry)
    {
        abort_unless($entry->user_id === $request->user()->id, 403);
        $cfg = config("worklog.types.{$request->user()->workspace}.{$entry->type}");
        abort_unless($cfg, 404);
        $key = $request->validate(['field' => ['required', 'string'], 'value' => ['nullable', 'string', 'max:190']]);
        abort_unless(isset($cfg['fields'][$key['field']]), 422);
        $f = $cfg['fields'][$key['field']];
        if ($f[1] === 'select' && $key['value'] !== null && !in_array($key['value'], $f[2], true)) {
            abort(422);
        }
        $d = $entry->data ?? [];
        $d[$key['field']] = $key['value'];
        $entry->update(['data' => $d]);
        return back()->with('ok', 'Diperbarui.');
    }

    public function destroy(Request $request, LogEntry $entry)
    {
        abort_unless($entry->user_id === $request->user()->id, 403);
        $entry->delete();
        return back()->with('ok', 'Catatan dihapus.');
    }
}

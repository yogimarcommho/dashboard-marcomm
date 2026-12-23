<?php

namespace App\Http\Controllers;

use App\Models\DesignJob;
use App\Models\Kpi;
use App\Models\Task;
use App\Models\TaskUpdate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private function canSee(User $u, Task $t): bool
    {
        return $u->isAdmin() || $t->assignee_id === $u->id || $t->created_by === $u->id;
    }

    public function store(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'due_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'in:tinggi,normal,rendah'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'kpi_id' => ['nullable', 'integer', 'exists:kpis,id'],
            'sla_class' => ['nullable', 'in:rutin,menengah,besar'],
            'branch' => ['nullable', 'string', 'max:60'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,xlsx,xls,csv,doc,docx,ppt,pptx,zip,ai,psd'],
        ], [], ['title' => 'tugas', 'due_date' => 'tenggat']);

        $assigneeId = $me->isAdmin() ? (int) ($data['assignee_id'] ?? $me->id) : $me->id;
        $assignee = User::findOrFail($assigneeId);
        $kpiId = isset($data['kpi_id']) && Kpi::where('id', $data['kpi_id'])->where('user_id', $assignee->id)->exists() ? (int) $data['kpi_id'] : null;

        // Brief desain dengan kelas SLA → menjadi job SLA di Meja Kerja Bowo
        if ($me->isAdmin() && !empty($data['sla_class']) && $assignee->workspace === 'bowo') {
            $start = now();
            $deadline = !empty($data['due_date']) && $data['sla_class'] !== 'rutin'
                ? \Carbon\Carbon::parse($data['due_date'])
                : DesignJob::computeDeadline($data['sla_class'], $start);
            $job = DesignJob::create([
                'assignee_id' => $assignee->id, 'created_by' => $me->id, 'title' => $data['title'],
                'branch' => $data['branch'] ?? null, 'details' => $data['notes'] ?? null,
                'sla_class' => $data['sla_class'], 'brief_at' => $start, 'deadline' => $deadline->toDateString(),
            ]);
            if ($request->hasFile('file')) {
                $f = $request->file('file');
                $job->update(['brief_path' => $f->store('brief', 'local'), 'brief_name' => mb_substr($f->getClientOriginalName(), 0, 190)]);
            }
            return back()->with('ok', "Brief terkirim ke {$assignee->name}. Deadline SLA: " . $deadline->translatedFormat('j F Y') . '.');
        }

        $task = Task::create([
            'assignee_id' => $assignee->id,
            'created_by' => $me->id,
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'priority' => $data['priority'] ?? 'normal',
            'kind' => $assignee->id === $me->id ? 'pribadi' : 'delegasi',
            'kpi_id' => $kpiId,
        ]);
        if ($request->hasFile('file')) {
            $this->attach($task, $me, $request->file('file'), 'Lampiran awal');
        }

        return back()->with('ok', $task->kind === 'delegasi' ? "Tugas terkirim ke Meja Kerja {$assignee->name}." : 'Tugas ditambahkan.');
    }

    public function show(Request $request, Task $task)
    {
        abort_unless($this->canSee($request->user(), $task), 403);
        $task->load('assignee', 'creator', 'kpi', 'updates.user', 'meeting');
        return view('workspace.task', ['task' => $task]);
    }

    public function update(Request $request, Task $task)
    {
        $me = $request->user();
        abort_unless($task->assignee_id === $me->id || $me->isAdmin(), 403);
        $data = $request->validate([
            'status' => ['nullable', 'in:baru,dikerjakan,selesai'],
            'body' => ['nullable', 'string', 'max:3000'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,xlsx,xls,csv,doc,docx,ppt,pptx,zip,mp4'],
        ]);

        if ($task->meeting_id && ($data['status'] ?? null) === 'selesai' && !$request->hasFile('file') && !$task->updates()->whereNotNull('path')->exists()) {
            return back()->with('error', 'Unggah file MOM dulu sebelum menandai selesai.');
        }

        if (!empty($data['status']) && $data['status'] !== $task->status && $task->status !== 'batal') {
            $task->status = $data['status'];
            $task->completed_at = $data['status'] === 'selesai' ? now() : null;
            $task->save();
            if (empty($data['body']) && !$request->hasFile('file')) {
                TaskUpdate::create(['task_id' => $task->id, 'user_id' => $me->id, 'body' => 'Status: ' . Task::STATUS[$data['status']]]);
            }
        }
        if (!empty($data['body']) || $request->hasFile('file')) {
            $request->hasFile('file')
                ? $this->attach($task, $me, $request->file('file'), $data['body'] ?? null)
                : TaskUpdate::create(['task_id' => $task->id, 'user_id' => $me->id, 'body' => $data['body']]);
            $task->touch();
        }
        return back()->with('ok', 'Tugas diperbarui.');
    }

    /** Centang cepat dari daftar tugas. */
    public function toggle(Request $request, Task $task)
    {
        $me = $request->user();
        abort_unless($task->assignee_id === $me->id, 403);
        if ($task->meeting_id && !$task->isDone() && !$task->updates()->whereNotNull('path')->exists()) {
            return redirect()->route('tasks.show', $task)->with('error', 'Unggah file MOM dulu, lalu tandai selesai.');
        }
        if ($task->status === 'batal') {
            return back();
        }
        $done = !$task->isDone();
        $task->update(['status' => $done ? 'selesai' : 'dikerjakan', 'completed_at' => $done ? now() : null]);
        return back()->with('ok', $done ? 'Tugas selesai.' : 'Tugas dibuka lagi.');
    }

    public function requestExtension(Request $request, Task $task)
    {
        abort_unless($task->assignee_id === $request->user()->id && $task->kind === 'delegasi', 403);
        $data = $request->validate([
            'ext_date' => ['required', 'date', 'after_or_equal:today'],
            'ext_reason' => ['required', 'string', 'max:190'],
        ], [], ['ext_date' => 'tenggat baru', 'ext_reason' => 'alasan']);
        $task->update($data + ['ext_status' => 'menunggu']);
        TaskUpdate::create(['task_id' => $task->id, 'user_id' => $request->user()->id, 'body' => 'Minta tenggat mundur ke ' . \Carbon\Carbon::parse($data['ext_date'])->format('d/m/Y') . ': ' . $data['ext_reason']]);
        return back()->with('ok', 'Permintaan mundur tenggat terkirim ke Marcomm.');
    }

    public function decideExtension(Request $request, Task $task)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $ok = $request->validate(['decision' => ['required', 'in:setuju,tolak']])['decision'] === 'setuju';
        if ($task->ext_status !== 'menunggu') {
            return back();
        }
        $task->update(['ext_status' => $ok ? 'disetujui' : 'ditolak', 'due_date' => $ok ? $task->ext_date : $task->due_date]);
        TaskUpdate::create(['task_id' => $task->id, 'user_id' => $request->user()->id, 'body' => $ok ? 'Permintaan mundur tenggat disetujui.' : 'Permintaan mundur tenggat ditolak.']);
        return back()->with('ok', $ok ? 'Tenggat baru disetujui.' : 'Permintaan ditolak.');
    }

    public function destroy(Request $request, Task $task)
    {
        $me = $request->user();
        abort_unless(($task->created_by === $me->id && $task->kind !== 'sistem') || $me->isAdmin(), 403);
        abort_if($task->meeting_id !== null, 422, 'Tugas MOM dihapus dengan menghapus jadwal meeting.');
        $task->delete();
        return redirect()->route('workspace')->with('ok', 'Tugas dihapus.');
    }

    public function file(Request $request, TaskUpdate $update)
    {
        abort_unless($update->path && $this->canSee($request->user(), $update->task), 403);
        abort_unless(Storage::disk('local')->exists($update->path), 404);
        return Storage::disk('local')->download($update->path, $update->original_name);
    }

    private function attach(Task $task, User $user, $file, ?string $body): void
    {
        TaskUpdate::create([
            'task_id' => $task->id, 'user_id' => $user->id, 'body' => $body,
            'path' => $file->store('tugas/' . $task->id, 'local'),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 190),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Models\Task;
use App\Models\User;
use App\Services\WorkingDays;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MeetingController extends Controller
{
    public const MOM_DAYS = 7;

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'date' => ['required', 'date'],
            'pic_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ], [], ['date' => 'tanggal meeting', 'pic_id' => 'PIC MOM']);

        $meeting = Meeting::create(['title' => $data['title'], 'date' => $data['date'], 'created_by' => $request->user()->id]);
        $due = WorkingDays::addWorkingDays(Carbon::parse($data['date']), self::MOM_DAYS);
        Task::create([
            'assignee_id' => $data['pic_id'],
            'created_by' => $request->user()->id,
            'title' => 'Tulis & bagikan MOM: ' . $meeting->title . ' (' . $meeting->date->format('d/m/Y') . ')',
            'notes' => 'Isi minimal: hadir, pembahasan, keputusan, action item (PIC & tenggat). Batas H+' . self::MOM_DAYS . ' hari kerja. Unggah file MOM lalu tandai selesai.',
            'due_date' => $due->toDateString(),
            'priority' => 'normal',
            'kind' => 'delegasi',
            'meeting_id' => $meeting->id,
        ]);
        $pic = User::find($data['pic_id']);
        return back()->with('ok', "Jadwal meeting disimpan. Tugas MOM masuk ke Meja Kerja {$pic->name}, batas " . $due->translatedFormat('j F Y') . '.');
    }

    public function update(Request $request, Meeting $meeting)
    {
        $data = $request->validate(['date' => ['required', 'date']]);
        $meeting->update($data);
        if ($meeting->momTask && !$meeting->momTask->isDone()) {
            $meeting->momTask->update([
                'due_date' => WorkingDays::addWorkingDays(Carbon::parse($data['date']), self::MOM_DAYS)->toDateString(),
                'title' => 'Tulis & bagikan MOM: ' . $meeting->title . ' (' . $meeting->date->format('d/m/Y') . ')',
            ]);
        }
        return back()->with('ok', 'Tanggal meeting diubah. Batas MOM ikut menyesuaikan.');
    }

    public function destroy(Meeting $meeting)
    {
        $meeting->delete();
        return back()->with('ok', 'Jadwal meeting dihapus.');
    }
}

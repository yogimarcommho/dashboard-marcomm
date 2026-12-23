<?php

namespace App\Http\Controllers;

use App\Models\DesignJob;
use App\Models\Event;
use App\Models\Holiday;
use App\Models\LogEntry;
use App\Models\Meeting;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $ym = $request->query('bulan', now()->format('Y-m'));
        try {
            $first = Carbon::createFromFormat('Y-m-d', $ym . '-01')->startOfDay();
        } catch (\Throwable) {
            $first = now()->startOfMonth();
        }
        $last = $first->copy()->endOfMonth();
        $scope = $me->isAdmin() ? 'tim' : $request->query('lihat', 'saya');
        $filterUser = $me->isAdmin() && $request->filled('orang') ? (int) $request->query('orang') : null;

        $users = User::where('is_active', true)->orderBy('sort')->get()->keyBy('id');
        $ids = $scope === 'saya' ? [$me->id] : ($filterUser ? [$filterUser] : $users->keys()->all());
        $range = [$first->toDateString(), $last->toDateString()];
        $items = [];
        $add = function (Carbon $date, array $item) use (&$items) {
            $items[$date->toDateString()][] = $item;
        };
        $mask = fn ($ownerId) => !$me->isAdmin() && $ownerId !== $me->id;

        foreach (Holiday::whereBetween('date', $range)->get() as $h) {
            $add($h->date, ['t' => $h->name, 'c' => '#C8001A', 'holiday' => true]);
        }
        $submit = (int) Setting::get('submit_day', 5);
        $review = (int) Setting::get('review_day', 15);
        $add($first->copy()->day($submit), ['t' => 'Batas submit laporan', 'c' => '#4A5260']);
        $add($first->copy()->day($review), ['t' => 'Review laporan', 'c' => '#4A5260']);

        foreach (Task::whereIn('assignee_id', $ids)->whereBetween('due_date', $range)->where('status', '!=', 'batal')->get() as $t) {
            $u = $users[$t->assignee_id] ?? null;
            $title = $mask($t->assignee_id) && $t->kind === 'pribadi' ? $t->title : $t->title;
            $add($t->due_date, ['t' => ($u && count($ids) > 1 ? $u->name . ': ' : '') . $title, 'c' => $u->color ?? '#6B7280', 'done' => $t->isDone(),
                'url' => $mask($t->assignee_id) ? null : route('tasks.show', $t)]);
        }
        foreach (DesignJob::whereIn('assignee_id', $ids)->whereBetween('deadline', $range)->get() as $j) {
            $u = $users[$j->assignee_id] ?? null;
            $add($j->deadline, ['t' => ($u && count($ids) > 1 ? $u->name . ': ' : '') . 'Deadline SLA ' . $j->title, 'c' => $u->color ?? '#D98A00', 'done' => $j->finished_at !== null]);
        }
        foreach (Meeting::whereBetween('date', $range)->get() as $m) {
            $add($m->date, ['t' => $m->title, 'c' => '#14171C']);
        }
        $eventQ = Event::with('user')->whereBetween('date', $range)->where(fn ($q) => $q->whereNull('user_id')->orWhereIn('user_id', $ids));
        foreach ($eventQ->get() as $e) {
            $add($e->date, ['t' => ($e->user && count($ids) > 1 ? $e->user->name . ': ' : '') . $e->title, 'c' => $e->user->color ?? '#4A5260',
                'event' => $e->id, 'canDelete' => $me->isAdmin() || $e->created_by === $me->id]);
        }
        foreach (LogEntry::whereIn('user_id', $ids)->whereIn('type', ['konten', 'iklan', 'blast'])->whereBetween('date', $range)->get() as $l) {
            $u = $users[$l->user_id] ?? null;
            $label = ['konten' => 'Konten', 'iklan' => 'Iklan', 'blast' => 'Blast'][$l->type];
            $add($l->date, ['t' => ($u && count($ids) > 1 ? $u->name . ': ' : '') . $label . ' · ' . $l->title, 'c' => $u->color ?? '#6B7280']);
        }

        $start = $first->copy()->startOfWeek(Carbon::MONDAY);
        $end = $last->copy()->endOfWeek(Carbon::SUNDAY);
        $holidayDates = Holiday::whereBetween('date', [$start->toDateString(), $end->toDateString()])->get()->map(fn ($h) => $h->date->toDateString())->all();
        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $days[] = ['date' => $d->copy(), 'in' => $d->month === $first->month, 'red' => $d->isSunday() || in_array($d->toDateString(), $holidayDates, true),
                'today' => $d->isToday(), 'items' => $items[$d->toDateString()] ?? []];
        }

        return view('calendar', [
            'first' => $first,
            'days' => $days,
            'scope' => $scope,
            'filterUser' => $filterUser,
            'staff' => User::staff()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'date' => ['required', 'date'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['title' => 'kegiatan', 'date' => 'tanggal']);
        $userId = $me->isAdmin() ? ($data['user_id'] ?? null) : $me->id;
        Event::create(['user_id' => $userId, 'title' => $data['title'], 'date' => $data['date'], 'notes' => $data['notes'] ?? null, 'created_by' => $me->id]);
        return back()->with('ok', 'Kegiatan ditambahkan ke kalender.');
    }

    public function destroy(Request $request, Event $event)
    {
        abort_unless($request->user()->isAdmin() || $event->created_by === $request->user()->id, 403);
        $event->delete();
        return back()->with('ok', 'Kegiatan dihapus.');
    }
}

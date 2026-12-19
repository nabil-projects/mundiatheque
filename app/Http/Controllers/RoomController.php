<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Room;
use App\Models\RoomReservation;
use App\Services\RoomService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    public function index(Request $r)
    {
        $date = $r->validate(['date' => 'nullable|date_format:Y-m-d'])['date'] ?? now()->toDateString();
        $day = Carbon::parse($date)->startOfDay();
        $rooms = Room::with(['reservations' => fn($q) => $q
            ->where('starts_at', '<', $day->copy()->addDay())
            ->where('ends_at', '>', $day)
            ->where(fn($slots) => $slots->where('status', 'confirmed')
                ->orWhere(fn($mine) => $mine->where('user_id', $r->user()->id)->where('status', 'pending')))
            ->orderBy('starts_at')])->get();

        return view('rooms.index', compact('rooms', 'date'));
    }

    public function request(Request $r, Room $room, RoomService $s)
    {
        if ($r->hasAny(['start_date', 'start_time', 'end_date', 'end_time'])) {
            $parts = $r->validate([
                'start_date' => 'required|date_format:Y-m-d',
                'end_date' => 'required|date_format:Y-m-d',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i',
            ]);
            $r->merge([
                'starts_at' => $parts['start_date'] . ' ' . $parts['start_time'] . ':00',
                'ends_at' => $parts['end_date'] . ' ' . $parts['end_time'] . ':00',
            ]);
        }

        $d = $r->validate([
            'starts_at' => 'required|date|after:now',
            'ends_at' => 'required|date|after:starts_at',
            'participants' => 'required|integer|min:1',
        ], [
            'starts_at.after' => 'Choisissez un début dans le futur.',
            'ends_at.after' => 'La fin doit suivre le début. Pour minuit, choisissez 00:00 le lendemain.',
        ]);
        $s->request($room, $r->user(), $d);

        return redirect()->route('rooms.reservations')->with('success', 'Votre demande de réservation a été envoyée avec succès. Elle est en attente de validation par l’administration.');
    }

    public function reservations(Request $r)
    {
        $r->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($r->filled('from'), 'after_or_equal:from')],
            'room_id' => 'nullable|integer|exists:rooms,id',
            'user_id' => 'nullable|integer',
            'view' => ['nullable', Rule::in(['list', 'day', 'week', 'month'])],
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'rejected', 'cancelled'])],
        ]);
        $q = RoomReservation::with('room', 'user');
        $admin = $r->routeIs('admin.*');
        if (! $admin) {
            $q->where('user_id', $r->user()->id);
        }
        foreach (['room_id', 'status', 'user_id'] as $f) {
            if ($r->filled($f) && ($admin || $f !== 'user_id')) {
                $q->where($f, $r->input($f));
            }
        }
        if ($r->filled('from')) {
            $q->where('ends_at', '>', Carbon::parse($r->input('from'))->startOfDay());
        }
        if ($r->filled('to')) {
            $q->where('starts_at', '<', Carbon::parse($r->input('to'))->startOfDay()->addDay());
        }
        $view = $r->input('view', 'list');
        $date = Carbon::parse($r->input('date', now()->toDateString()));
        $calendarDays = [];
        if (in_array($view, ['day', 'week', 'month'])) {
            $start = match ($view) {
                'week' => $date->copy()->startOfWeek(),
                'month' => $date->copy()->startOfMonth(),
                default => $date->copy()->startOfDay()
            };
            $end = match ($view) {
                'week' => $date->copy()->endOfWeek(),
                'month' => $date->copy()->endOfMonth(),
                default => $date->copy()->endOfDay()
            };
            $q->where('starts_at', '<', $end->copy()->addSecond())->where('ends_at', '>', $start);
            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $calendarDays[] = $day->copy();
            }
        }

        $q->orderBy('starts_at');

        return view('rooms.reservations', ['reservations' => $view === 'list' ? $q->paginate(15)->withQueryString() : $q->get(), 'rooms' => Room::all(), 'admin' => $admin, 'calendar' => $view !== 'list', 'calendarDays' => $calendarDays, 'calendarView' => $view]);
    }

    public function cancel(RoomReservation $reservation)
    {
        abort_unless($reservation->user_id === auth()->id() && ! $reservation->activity_id, 403);
        DB::transaction(function () use ($reservation) {
            Room::lockForUpdate()->findOrFail($reservation->room_id);
            $reservation = RoomReservation::lockForUpdate()->findOrFail($reservation->id);
            if (! in_array($reservation->status, ['pending', 'confirmed']) || $reservation->starts_at->isPast()) {
                throw ValidationException::withMessages(['operation' => 'Annulation non autorisée.']);
            }
            $reservation->update(['status' => 'cancelled']);
        });

        return back()->with('success', 'Réservation annulée.');
    }

    public function decide(Request $r, RoomReservation $reservation, RoomService $s)
    {
        $d = $r->validate(['status' => ['required', Rule::in(['confirmed', 'rejected'])], 'reason' => 'nullable|string|max:2000']);
        $s->decide($reservation, $d['status'], $d['reason'] ?? null);

        return back()->with('success', 'Demande traitée avec succès.');
    }

    public function create()
    {
        return view('admin.room-form', ['room' => new Room]);
    }

    public function edit(Room $room)
    {
        return view('admin.room-form', compact('room'));
    }

    public function store(Request $r)
    {
        $this->save($r, new Room);

        return redirect()->route('rooms.index')->with('success', 'Salle ajoutée avec succès.');
    }

    public function update(Request $r, Room $room)
    {
        $this->save($r, $room);

        return redirect()->route('rooms.index')->with('success', 'Salle modifiée avec succès.');
    }

    private function save(Request $r, Room $room)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique('rooms')->ignore($room->id)], 'capacity' => 'required|integer|min:1|max:10000', 'equipment' => 'nullable|string|max:2000', 'status' => ['required', Rule::in(['active', 'maintenance'])]]);
        DB::transaction(function () use ($room, $d) {
            if ($room->exists) {
                $room = Room::lockForUpdate()->findOrFail($room->id);
            }
            if ($room->exists && $room->reservations()->where('status', 'confirmed')->where('ends_at', '>', now())->where('participants', '>', $d['capacity'])->exists()) {
                throw ValidationException::withMessages(['capacity' => 'Capacité inférieure à une réservation confirmée.']);
            }
            $room->fill($d)->save();
        });
    }

    public function destroy(Room $room)
    {
        DB::transaction(function () use ($room) {
            $room = Room::lockForUpdate()->findOrFail($room->id);
            if ($room->reservations()->exists() || Activity::where('room_id', $room->id)->exists()) {
                throw ValidationException::withMessages(['operation' => 'Impossible de supprimer cette salle : des réservations ou un historique sont enregistrés. Utilisez la maintenance.']);
            }
            $room->delete();
        });

        return back()->with('success', 'Salle supprimée.');
    }
}

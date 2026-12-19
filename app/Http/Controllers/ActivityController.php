<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Registration;
use App\Models\Room;
use App\Services\ActivityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $r)
    {
        Activity::where('kind', 'proposal')->where('status', 'open')->where('vote_deadline', '<=', now())->update(['status' => 'closed']);
        $q = Activity::with('user', 'room')->withCount('votes');
        if (! $r->user()->isAdmin()) {
            $q->where(fn($q) => $q->where('kind', 'event')->orWhereIn('status', ['open', 'closed'])->orWhere('user_id', auth()->id()));
        }
        if ($r->filled('q')) {
            $q->where('title', 'like', '%' . $r->input('q') . '%');
        }
        foreach (['kind', 'status'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->input($f));
            }
        }
        $q->orderBy($r->input('sort') === 'votes' ? 'votes_count' : 'created_at', 'desc');

        return view('activities.index', ['activities' => $q->paginate(12)->withQueryString()]);
    }

    public function show(Activity $activity)
    {
        abort_if($activity->kind === 'proposal' && in_array($activity->status, ['pending', 'rejected', 'archived']) && $activity->user_id !== auth()->id() && ! auth()->user()->isAdmin(), 404);
        $activity->load('user', 'room', 'registrations.user');

        return view('activities.show', compact('activity'));
    }

    public function propose(Request $r)
    {
        $d = $r->validate(['title' => 'required|string|max:255', 'description' => 'required|string|max:10000']);
        Activity::create($d + ['user_id' => auth()->id()]);

        return back()->with('success', "Votre proposition d'activité a été envoyée avec succès.");
    }

    public function mine()
    {
        return view('activities.mine', ['proposals' => Activity::where('user_id', auth()->id())->where('kind', 'proposal')->latest()->get(), 'registrations' => Registration::with('activity.room')->where('user_id', auth()->id())->latest()->get()]);
    }

    public function vote(Activity $activity, ActivityService $s)
    {
        $s->vote($activity, auth()->user());

        return back()->with('success', 'Vote enregistré.');
    }

    public function register(Activity $activity, ActivityService $s)
    {
        $s->register($activity, auth()->user());

        return back()->with('success', $activity->registrations()->where('user_id', auth()->id())->value('status') === 'waiting' ? "Vous avez été ajouté à la liste d'attente." : 'Votre inscription a été confirmée avec succès.');
    }

    public function withdraw(Registration $registration, ActivityService $s)
    {
        abort_unless($registration->user_id === auth()->id(), 403);
        $s->withdraw($registration);

        return back()->with('success', 'Participation annulée.');
    }

    public function moderate(Request $r, Activity $activity)
    {
        abort_unless($activity->kind === 'proposal', 422);
        $d = $r->validate(['status' => ['required', Rule::in(['open', 'archived', 'rejected'])], 'vote_deadline' => 'required_if:status,open|nullable|date|after:now']);
        $activity->update($d);

        return back()->with('success', 'Proposition modérée.');
    }

    public function create()
    {
        return $this->form(new Activity);
    }

    public function edit(Activity $activity)
    {
        return $this->form($activity);
    }

    private function form(Activity $activity)
    {
        return view('admin.activity-form', compact('activity') + ['rooms' => Room::where('status', 'active')->get()]);
    }

    public function store(Request $r, ActivityService $s)
    {
        $s->saveEvent($this->data($r), auth()->user());

        return redirect()->route('activities.index')->with('success', 'Événement ajouté avec succès.');
    }

    public function update(Request $r, Activity $activity, ActivityService $s)
    {
        $s->saveEvent($this->data($r), auth()->user(), $activity, $r->boolean('manual'));

        return redirect()->route('activities.show', $activity)->with('success', 'Événement enregistré avec succès.');
    }

    private function data(Request $r): array
    {
        $d = $r->validate(['title' => 'required|string|max:255', 'description' => 'required|string|max:10000', 'starts_at' => 'required|date|after:now', 'ends_at' => 'required|date|after:starts_at', 'room_id' => 'nullable|exists:rooms,id', 'location' => 'nullable|required_without:room_id|string|max:255', 'capacity' => 'required|integer|min:1|max:10000', 'registration_open' => 'required|boolean', 'manual' => 'sometimes|accepted']);
        unset($d['manual']);

        return $d;
    }

    public function destroy(Activity $activity, ActivityService $s)
    {
        $s->delete($activity);

        return redirect()->route('activities.index')->with('success', 'Événement supprimé et participants notifiés.');
    }
}

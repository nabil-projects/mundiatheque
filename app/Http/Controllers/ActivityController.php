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
    // Liste les propositions et les evenements avec leurs filtres.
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

    // Charge le detail d'une activite apres verification de sa visibilite.
    public function show(Activity $activity)
    {
        abort_if($activity->kind === 'proposal' && in_array($activity->status, ['pending', 'rejected', 'archived']) && $activity->user_id !== auth()->id() && ! auth()->user()->isAdmin(), 404);
        $activity->load('user', 'room', 'registrations.user');

        return view('activities.show', compact('activity'));
    }

    // Enregistre une nouvelle proposition envoyee par un lecteur.
    public function propose(Request $r)
    {
        $d = $r->validate(['title' => 'required|string|max:255', 'description' => 'required|string|max:10000']);
        Activity::create($d + ['user_id' => auth()->id()]);

        return back()->with('success', "Votre proposition d'activité a été envoyée avec succès.");
    }

    // Retourne les propositions et inscriptions de l'utilisateur courant.
    public function mine()
    {
        return view('activities.mine', ['proposals' => Activity::where('user_id', auth()->id())->where('kind', 'proposal')->latest()->get(), 'registrations' => Registration::with('activity.room')->where('user_id', auth()->id())->latest()->get()]);
    }

    // Delegue l'enregistrement du vote au service metier.
    public function vote(Activity $activity, ActivityService $s)
    {
        $s->vote($activity, auth()->user());

        return back()->with('success', 'Vote enregistré.');
    }

    // Inscrit le lecteur ou le place dans la liste d'attente.
    public function register(Activity $activity, ActivityService $s)
    {
        $s->register($activity, auth()->user());

        return back()->with('success', $activity->registrations()->where('user_id', auth()->id())->value('status') === 'waiting' ? "Vous avez été ajouté à la liste d'attente." : 'Votre inscription a été confirmée avec succès.');
    }

    // Autorise uniquement l'utilisateur concerne a annuler son inscription.
    public function withdraw(Registration $registration, ActivityService $s)
    {
        abort_unless($registration->user_id === auth()->id(), 403);
        $s->withdraw($registration);

        return back()->with('success', 'Participation annulée.');
    }

    // Modere une proposition et fixe son delai de vote si necessaire.
    public function moderate(Request $r, Activity $activity)
    {
        abort_unless($activity->kind === 'proposal', 422);
        $d = $r->validate(['status' => ['required', Rule::in(['open', 'archived', 'rejected'])], 'vote_deadline' => 'required_if:status,open|nullable|date|after:now']);
        $activity->update($d);

        return back()->with('success', 'Proposition modérée.');
    }

    // Affiche le formulaire de creation d'un evenement.
    public function create()
    {
        return $this->form(new Activity);
    }

    // Affiche le formulaire pre-rempli pour modifier un evenement.
    public function edit(Activity $activity)
    {
        return $this->form($activity);
    }

    // Prepare les salles actives disponibles dans le formulaire.
    private function form(Activity $activity)
    {
        return view('admin.activity-form', compact('activity') + ['rooms' => Room::where('status', 'active')->get()]);
    }

    // Cree un evenement et redirige vers le catalogue des activites.
    public function store(Request $r, ActivityService $s)
    {
        $s->saveEvent($this->data($r), auth()->user());

        return redirect()->route('activities.index')->with('success', 'Événement ajouté avec succès.');
    }

    // Met a jour un evenement et sa reservation de salle.
    public function update(Request $r, Activity $activity, ActivityService $s)
    {
        $s->saveEvent($this->data($r), auth()->user(), $activity, $r->boolean('manual'));

        return redirect()->route('activities.show', $activity)->with('success', 'Événement enregistré avec succès.');
    }

    // Centralise les regles de validation des evenements.
    private function data(Request $r): array
    {
        $d = $r->validate(['title' => 'required|string|max:255', 'description' => 'required|string|max:10000', 'starts_at' => 'required|date|after:now', 'ends_at' => 'required|date|after:starts_at', 'room_id' => 'nullable|exists:rooms,id', 'location' => 'nullable|required_without:room_id|string|max:255', 'capacity' => 'required|integer|min:1|max:10000', 'registration_open' => 'required|boolean', 'manual' => 'sometimes|accepted']);
        unset($d['manual']);

        return $d;
    }

    // Supprime l'evenement via le service afin de notifier les participants.
    public function destroy(Activity $activity, ActivityService $s)
    {
        $s->delete($activity);

        return redirect()->route('activities.index')->with('success', 'Événement supprimé et participants notifiés.');
    }
}

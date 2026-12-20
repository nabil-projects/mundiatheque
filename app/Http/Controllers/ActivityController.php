<?php

namespace App\Http\Controllers;

//importation les fichier
use App\Models\Activity;
use App\Models\Registration;
use App\Models\Room;
use App\Services\ActivityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class ActivityController extends Controller
{
    // Afficher toutes les activités avec la recherche et les filtres.
    public function index(Request $request)
    {
        // Fermer les propositions dont le vote est terminé.
        $this->closeExpiredProposals();

        //On prend l'activité avec l'utilisateur et la salle, et on compte le nombre de votes.
        $activities = Activity::with('user', 'room')->withCount('votes');

        // Sauf si c'est un admin, on ne laisse que les activités qu'il est autorisé à voir.
        if (! $request->user()->isAdmin()) {
            // Ce groupe utilise la condition OR entre les règles.
            $activities->where(function ($query) {
                // Les événements sont visibles par tout le monde.
                $query->where('kind', 'event')
                    // Les propositions ouvertes ou fermées sont visibles.
                    ->orWhereIn('status', ['open', 'closed'])
                    // L'utilisateur peut voir sa proposition.
                    ->orWhere('user_id', auth()->id());
            });
        }

        // On applique la recherche et les filtres qui viennent de l'URL.
        $this->applyFilters($activities, $request);

        // Sauf si je choisis sort=votes, on les trie par nombre de votes.
        $sort = $request->input('sort') === 'votes'
            // La colonne qu'on va utiliser pour le classement.
            ? 'votes_count'
            // L'ordre normal est la dernière activité.
            : 'created_at';

        // On les trie du plus récent au plus ancien.
        $activities->orderBy($sort, 'desc');

        // On envoie les résultats à la page avec pagination.
        return view('activities.index', [
            //Chaque page contient 12 activités et on garde les filtres.
            'activities' => $activities->paginate(12)->withQueryString(),
        ]);
    }

    //Afficher les détails de l'activité de l'unité.
    public function show(Activity $activity)
    {
        //On sait quelle proposition est spéciale ou pas pour cet utilisateur.
        $privateProposal = $activity->kind === 'proposal'
            //Ces cas cachés de proposition.
            && in_array($activity->status, ['pending', 'rejected', 'archived'])
            //Son propriétaire peut la voir.
            && $activity->user_id !== auth()->id()
            //Et l'admin peut tout voir en entier.
            && ! auth()->user()->isAdmin();

        //Si c'était privé, on retourne 404.
        abort_if($privateProposal, 404);

        // On va récupérer les relations dont la page aura besoin.
        $activity->load('user', 'room', 'registrations.user');

        // On montre la page des détails.
        return view('activities.show', compact('activity'));
    }

    //Créer une nouvelle proposition par le lecteur.
    public function propose(Request $request)
    {
        //On vérifie l'adresse et la description.
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
        ]);

        // On enregistre la proposition et on la relie à l'utilisateur actuel.
        Activity::create($data + ['user_id' => auth()->id()]);

        
        return back()->with('success', "Votre proposition d'activité a été envoyée avec succès.");
    }

    // Afficher les propositions et les inscriptions de l'utilisateur actuel.
    public function mine()
    {
        //On ne prend que les propositions faites par l'utilisateur.
        $proposals = Activity::where('user_id', auth()->id())
            // On ne garde que le type proposal.
            ->where('kind', 'proposal')
            // Le nouveau se voit en premier.
            ->latest()
            //Exécuter la requête
            ->get();

        // On récupère les inscriptions des utilisateurs avec leur activité et leur salle.
        $registrations = Registration::with('activity.room')
            //Filtrer selon l'utilisateur actuel.
            ->where('user_id', auth()->id())
            //Le nouveau se voit en premier.
            ->latest()
            //Exécuter la requête.
            ->get();

        // On envoie deux variables à la page.
        return view('activities.mine', compact('proposals', 'registrations'));
    }

    // Enregistrement du vote.
    public function vote(Activity $activity, ActivityService $service)
    {
        // Le service vérifie la date limite et empêche le vote en double.
        $service->vote($activity, auth()->user());

        //Message de réussite.
        return back()->with('success', 'Vote enregistré.');
    }

    // Inscription de l'utilisateur dans l'activité.
    public function register(Activity $activity, ActivityService $service)
    {
        //Le service décide si c'est confirmé ou en attente.
        $service->register($activity, auth()->user());

        // On connaît le statut de la nouvelle inscription.
        $status = $activity->registrations()
            // Je cherche l'enregistrement de l'utilisateur actuel.
            ->where('user_id', auth()->id())
            //On ne rapporte que le statut.
            ->value('status');

        // Le message change selon que tu confirmes l'inscription ou que tu entres en attente.
        $message = $status === 'waiting'
            
            ? "Vous avez été ajouté à la liste d'attente."
            
            : 'Votre inscription a été confirmée avec succès.';

        //On retourne à la page avec un message approprié.
        return back()->with('success', $message);
    }

    // Annuler l'inscription de l'utilisateur.
    public function withdraw(Registration $registration, ActivityService $service)
    {
        // Seul le propriétaire de l'inscription peut l'annuler.
        abort_unless($registration->user_id === auth()->id(), 403);
        //Le service peut l'annuler et quelqu'un peut sortir de la liste d'attente.
        $service->withdraw($registration);

        
        return back()->with('success', 'Participation annulée.');
    }

    // Modification de l'état de la proposition par l'admin.
    public function moderate(Request $request, Activity $activity)
    {
        //Cette opération est autorisée uniquement pour la proposition.
        abort_unless($activity->kind === 'proposal', 422);

        // Vérifie l'état et l'heure de fin du vote.
        $data = $request->validate([
            //Les cas permis.
            'status' => ['required', Rule::in(['open', 'archived', 'rejected'])],
            // La date limite est obligatoire mais le statut n'est pas rempli, il est ouvert.
            'vote_deadline' => 'required_if:status,open|nullable|date|after:now',
        ]);

        //Met à jour la proposition avec les bonnes informations.
        $activity->update($data);

        
        return back()->with('success', 'Proposition modérée.');
    }

    //Ouvre le formulaire pour une nouvelle activité.
    public function create()
    {
        // envoyer un modèle vide pour le formulaire.
        return $this->showForm(new Activity());
    }

    //Ouvre le formulaire de l'activité qui est là.
    public function edit(Activity $activity)
    {
        //Jenvoyer l'activité pour remplir le formulaire.
        return $this->showForm($activity);
    }

    // Enregistrer un nouvel événement.
    public function store(Request $request, ActivityService $service)
    {
        //On vérifie les données et le service quand il enregistre l'événement et la réservation de la salle.
        $service->saveEvent($this->validateEvent($request), auth()->user());

        // On revient au catalogue des activités evec le message success .
        return redirect()->route('activities.index')
            
            ->with('success', 'Événement ajouté avec succès.');
    }

    //Modifier un événement existant.
    public function update(Request $request, Activity $activity, ActivityService $service)
    {
        // Enregistrer les modifications avec possibilité de validation manuelle.
        $service->saveEvent(
            //les données qui ont passé la validation.
            $this->validateEvent($request),
            //L'utilisateur actuel.
            auth()->user(),
            // l'activité qui va changer
            $activity,
            // Est-ce que l'admin a choisi la validation manuelle ?
            $request->boolean('manual')
        );

        // .Revenons aux détails de l'activité
        return redirect()->route('activities.show', $activity)
            
            ->with('success', 'Événement enregistré avec succès.');
    }

    //Supprimer l'événement.
    public function destroy(Activity $activity, ActivityService $service)
    {
        // Le service supprime l'événement et la réservation et informe les participants.
        $service->delete($activity);

        // Revenons à la liste des activités.
        return redirect()->route('activities.index')
            
            ->with('success', 'Événement supprimé et participants notifiés.');
    }

    //Les propositions qui ont dépassé la date limite de vote sont fermées.
    private function closeExpiredProposals()
    {
        // On cherche les propositions ouvertes et terminées.
        Activity::where('kind', 'proposal')
            // Le type doit être proposal.
            ->where('status', 'open')
            //la date limite est passée.
            ->where('vote_deadline', '<=', now())
            // On va changer le statut en fermé.
            ->update(['status' => 'closed']);
    }

    //Applique search, kind et status.
    private function applyFilters($activities, Request $request)
    {
        //Sauf si l'utilisateur tape un mot, on cherche dans le titre.
        if ($request->filled('q')) {
            $activities->where('title', 'like', '%' . $request->input('q') . '%');
        }

        // Filtrer par type si c'est disponible.
        if ($request->filled('kind')) {
            $activities->where('kind', $request->input('kind'));
        }

        // Filtre selon l'état si disponible.
        if ($request->filled('status')) {
            $activities->where('status', $request->input('status'));
        }
    }

    // Préparer les données du formulaire.
    private function showForm(Activity $activity)
    {
        //On ne prend que les salles actives.
        $rooms = Room::where('status', 'active')->get();

        //On montre le formulaire avec l'activité et les salles.
        return view('admin.activity-form', compact('activity', 'rooms'));
    }

    // validation de l'événement
    private function validateEvent(Request $request): array
    {
        //Toutes les conditions doivent être correctes avant de sauvegarder.
        $data = $request->validate([
            
            'title' => 'required|string|max:255',
          
            'description' => 'required|string|max:10000',
           
            'starts_at' => 'required|date|after:now',
           
            'ends_at' => 'required|date|after:starts_at',
            
            'room_id' => 'nullable|exists:rooms,id',
           
            'location' => 'nullable|required_without:room_id|string|max:255',
            
            'capacity' => 'required|integer|min:1|max:10000',
           
            'registration_open' => 'required|boolean',
       
            'manual' => 'sometimes|accepted',
        ]);

        //La colonne manual ne va pas dans activities, donc on l'enlève avant de sauvegarder.
        unset($data['manual']);

        //On ne retourne que les données propres.
        return $data;
    }
}

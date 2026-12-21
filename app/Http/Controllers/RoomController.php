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

// Le contrôleur est responsable de la gestion des salles.
class RoomController extends Controller
{
    // Afficher les salles et les réservations pour un jour précis.
    public function index(Request $request)
    {
        
        // On vérifie la date, et si ce n'est pas le cas, on utilise aujourd'hui.
        $date = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ])['date'] ?? now()->toDateString();

        //  début de journée choisi.
        $day = Carbon::parse($date)->startOfDay();
        // Au début de la journée suivante, on va fixer la durée.
        $tomorrow = $day->copy()->addDay();

        // On prend toutes les salles avec toutes les réservations appropriées.
        $rooms = Room::with(['reservations' => function ($query) use ($day, $tomorrow) {
            // La réservation doit commencer avant la fin de la journée.
            $query->where('starts_at', '<', $tomorrow)
                // Et elle devrait se détendre après le début de la journée.
                ->where('ends_at', '>', $day)
                //Ces conditions déterminent ce que l'utilisateur voit.
                ->where(function ($query) {
                    //Les réservations sont confirmées pour tout le monde.
                    $query->where('status', 'confirmed')
                        //Ou la réservation en attente de l'utilisateur actuel.
                        ->orWhere(function ($query) {
                            // La réservation doit appartenir au même utilisateur.
                            $query->where('user_id', auth()->id())
                                //Sauf que le cas doit être en attente.
                                ->where('status', 'pending');
                        });
                })
                // On organise les réservations selon l'heure de début.
                ->orderBy('starts_at');
        }])->get();

        
        return view('rooms.index', compact('rooms', 'date'));
    }

    // Créer une réservation de salle.
    public function request(Request $request, Room $room, RoomService $service)
    {
        // Convertir la date/heure séparée en starts_at et ends_at.
        $this->convertDateFields($request);

        // Vérifie l'heure de la réservation et le nombre de participants.
        $data = $request->validate([
            'starts_at' => 'required|date|after:now',
            'ends_at' => 'required|date|after:starts_at',
            'participants' => 'required|integer|min:1',
        ]);

        //Le service vérifie la capacité et les conflits puis crée la réservation.
        $service->request($room, auth()->user(), $data);

        
        return redirect()->route('rooms.reservations')
            
            ->with('success', 'Votre demande de réservation a été envoyée.');
    }

    //Afficher les réservations de l'utilisateur ou toutes pour l'admin.
    public function reservations(Request $request)
    {
        //Vérifie tous les filtres.
        $this->validateReservationFilters($request);

        // la route d'admin décide si l'utilisateur est admin.
        $isAdmin = $request->routeIs('admin.*');
        // requête de base avec room et user.
        $reservations = RoomReservation::with('room', 'user');

        //L'utilisateur normal ne voit que ses propres réservations.
        if (! $isAdmin) {
            $reservations->where('user_id', auth()->id());
        }

        //On applique les filtres de chambre/statut/date.
        $this->filterReservations($reservations, $request, $isAdmin);

        //La vue peut être affichée sous forme de liste, par jour, par semaine ou par mois.
        $view = $request->input('view', 'list');
        //La date à partir de laquelle le calendrier sera affiché.
        $date = Carbon::parse($request->input('date', now()->toDateString()));
        //En mode liste, nous n’avons pas besoin d’afficher les jours du calendrier.
        $calendarDays = [];

        //Si la vue est en mode calendrier, nous calculons les dates de début et de fin.
        if ($view !== 'list') {
            // Définir la période en fonction de la vue sélectionnée : jour, semaine ou mois.
            [$start, $end] = $this->calendarPeriod($view, $date);
            // Récupérer uniquement les réservations qui chevauchent la période définie.
            $reservations->where('starts_at', '<', $end->copy()->addSecond())
                ->where('ends_at', '>', $start);
            // Créer un tableau des jours qui apparaîtront dans le calendrier.
            $calendarDays = $this->makeCalendarDays($start, $end);
        }

        // Trier les réservations par heure de début.
        $reservations->orderBy('starts_at');

        // Afficher les données sur la page.
        return view('rooms.reservations', [
            // La liste utilise la pagination, le calendrier récupère tous les résultats.
            'reservations' => $view === 'list'
                ? $reservations->paginate(15)->withQueryString()
                : $reservations->get(),
            //Toutes les salles pour les filtres.
            'rooms' => Room::all(),
            //Est-ce que l'utilisateur est admin ?
            'admin' => $isAdmin,
            //C'est quoi la page calendrier
            'calendar' => $view !== 'list',
            // Les jours du calendrier.
            'calendarDays' => $calendarDays,
            // Type de vue du calendrier.
            'calendarView' => $view,
        ]);
    }

    // Annuler une réservation personnelle.
    public function cancel(RoomReservation $reservation)
    {
        // Seul le propriétaire de la réservation peut l'annuler, et la réservation d'activité ne peut pas être annulée ici.
        abort_unless(
            $reservation->user_id === auth()->id() && ! $reservation->activity_id,
            403
        );

        // Fais la transaction pour qu'il n'y ait pas de conflit dans la modification.
        DB::transaction(function () use ($reservation) {
            //On ferme la chambre pendant l'opération.
            Room::lockForUpdate()->findOrFail($reservation->room_id);
            //On va refaire une réservation avec verrou.
            $reservation = RoomReservation::lockForUpdate()->findOrFail($reservation->id);

            // Je ne peux pas annuler une réservation qui est terminée ou commencée.
            if (! in_array($reservation->status, ['pending', 'confirmed'])
                || $reservation->starts_at->isPast()) {
                //On montre une erreur de validation à l'utilisateur.
                throw ValidationException::withMessages([
                    'operation' => 'Annulation non autorisée.',
                ]);
            }

            //On change l'état en annulé.
            $reservation->update(['status' => 'cancelled']);
        });

        //message success
        return back()->with('success', 'Réservation annulée.');
    }

    //l'admin confirme ou refuse la réservation.
    public function decide(Request $request, RoomReservation $reservation, RoomService $service)
    {
        // le statut doit être confirmé ou rejeté, et la raison est optionnelle.
        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'rejected'])],
            'reason' => 'nullable|string|max:2000',
        ]);

        //Le service s'occupe de la vérification, de la mise à jour et de la notification.
        $service->decide($reservation, $data['status'], $data['reason'] ?? null);

       
        return back()->with('success', 'Demande traitée avec succès.');
    }

    //Ouvre le formulaire pour une nouvelle salle.
    public function create()
    {
        //Je vais envoyer une chambre vide pour le formulaire.
        return view('admin.room-form', ['room' => new Room()]);
    }

    //Ouvre le formulaire de la salle disponible.
    public function edit(Room $room)
    {
        //Je vais envoyer la salle pour le formulaire.
        return view('admin.room-form', compact('room'));
    }

    //enregistre une nouvelle salle.
    public function store(Request $request)
    {
        //La même méthode fait la validation et l'enregistrement.
        $this->saveRoom($request, new Room());

        //Revenons à la liste des salles.
        return redirect()->route('rooms.index')
           
            ->with('success', 'Salle ajoutée avec succès.');
    }

    //Modifier une salle existante.
    public function update(Request $request, Room $room)
    {
        //On utilise la même logique de mémorisation.
        $this->saveRoom($request, $room);

        //Revenons à la liste des salles.
        return redirect()->route('rooms.index')
            
            ->with('success', 'Salle modifiée avec succès.');
    }

    //Supprimer la salle.
    public function destroy(Room $room)
    {
        // transaction pour se protéger contre les modifications simultanées.
        DB::transaction(function () use ($room) {
            //On prend une chambre avec verrou.
            $room = Room::lockForUpdate()->findOrFail($room->id);

            // Voyons si elle a des réservations.
            $hasReservations = $room->reservations()->exists();
            // On va voir s'il y a une activité liée à la salle.
            $hasActivities = Activity::where('room_id', $room->id)->exists();

            //La salle qui a de l'histoire ne doit pas être supprimée.
            if ($hasReservations || $hasActivities) {
                //On demande à l'admin d'utiliser la maintenance.
                throw ValidationException::withMessages([
                    'operation' => 'Impossible de supprimer cette salle. Utilisez la maintenance.',
                ]);
            }

            // Supprime la salle sauf ce qu'elle a dans l'historique.
            $room->delete();
        });

     
        return back()->with('success', 'Salle supprimée.');
    }

    // Transformer quatre champs en deux dates.
    private function convertDateFields(Request $request)
    {
        // Si les dates existent déjà, ne rien faire.
        if (! $request->hasAny(['start_date', 'start_time', 'end_date', 'end_time'])) {
            return;
        }

        // Vérifier les dates et les heures séparées.
        $parts = $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
        ]);

        // Combiner la date et l'heure dans une seule date.
        $request->merge([
            'starts_at' => $parts['start_date'] . ' ' . $parts['start_time'] . ':00',
            'ends_at' => $parts['end_date'] . ' ' . $parts['end_time'] . ':00',
        ]);
    }

    // Vérifier les filtres des réservations.
    private function validateReservationFilters(Request $request)
    {
        // Liste de tous les filtres autorisés.
        $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('from'), 'after_or_equal:from'),
            ],
            'room_id' => 'nullable|integer|exists:rooms,id',
            'user_id' => 'nullable|integer',
            'view' => ['nullable', Rule::in(['list', 'day', 'week', 'month'])],
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'rejected', 'cancelled'])],
        ]);
    }

    private function filterReservations($reservations, Request $request, bool $isAdmin)
    {
        // Appliquer les filtres remplis par l'utilisateur.
        foreach (['room_id', 'status', 'user_id'] as $field) {
            // Le filtre user_id est réservé à l'administrateur.
            if ($request->filled($field) && ($isAdmin || $field !== 'user_id')) {
                $reservations->where($field, $request->input($field));
            }
        }

        // Filtrer à partir d'une date.
        if ($request->filled('from')) {
            // Calculer le début de la journée.
            $from = Carbon::parse($request->input('from'))->startOfDay();
            // La réservation doit finir après cette date.
            $reservations->where('ends_at', '>', $from);
        }

        // Filtrer jusqu'à une date.
        if ($request->filled('to')) {
            // Calculer le début du jour suivant.
            $to = Carbon::parse($request->input('to'))->startOfDay()->addDay();
            // La réservation doit commencer avant cette date.
            $reservations->where('starts_at', '<', $to);
        }
    }

    // Déterminer le début et la fin du calendrier.
    private function calendarPeriod(string $view, Carbon $date): array
    {
        
        // Calendrier d'une semaine.
        if ($view === 'week') {
            return [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()];
        }

        // Calendrier d'un mois.
        if ($view === 'month') {
            return [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()];
        }

        // Par défaut, le calendrier affiche un seul jour.
        return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];
        
    }

    // Créer la liste des jours entre le début et la fin.
    private function makeCalendarDays(Carbon $start, Carbon $end): array
    {
        // Tableau qui va contenir les jours.
        $days = [];

        // Ajouter chaque jour jusqu'à la date de fin.
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            // Ajouter une copie pour garder la date originale.
            $days[] = $day->copy();
        }

        // Retourner les jours à la vue.
        return $days;
    }

    // Vérifier et enregistrer une salle.
    private function saveRoom(Request $request, Room $room)
    {
        
        // Vérifier les informations de la salle.
        $data = $request->validate([
            // Le nom est obligatoire et unique.
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rooms')->ignore($room->id),
            ],
            'capacity' => 'required|integer|min:1|max:10000',
            'equipment' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(['active', 'maintenance'])],
        ]);

        // Utiliser une transaction pour protéger la capacité.
        DB::transaction(function () use ($room, $data) {
            
            // Si la salle existe, la verrouiller avant la modification.
            if ($room->exists) {
                $room = Room::lockForUpdate()->findOrFail($room->id);
            }

            // Vérifier si une réservation dépasse la nouvelle capacité.
            $hasBigReservation = $room->exists
                && $room->reservations()
                    ->where('status', 'confirmed')
                    ->where('ends_at', '>', now())
                    ->where('participants', '>', $data['capacity'])
                    ->exists();

            // Refuser une capacité plus petite qu'une réservation existante.
            if ($hasBigReservation) {
                throw ValidationException::withMessages([
                    'capacity' => 'La capacité est inférieure à une réservation confirmée.',
                ]);
            }

            // Remplir le modèle et enregistrer les données.
            $room->fill($data)->save();
        });
    }
}

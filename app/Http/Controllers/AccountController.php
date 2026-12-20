<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Copy;
use App\Models\Loan;
use App\Models\Registration;
use App\Models\RoomReservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    // Recalcule les indicateurs à chaque ouverture et les transmet à la vue Blade admin.dashboard.
    public function dashboard()
    {
        return view('admin.dashboard', [
            // Un titre est une fiche du catalogue. Il peut avoir plusieurs exemplaires physiques.
            'titles' => Book::where('archived', false)->count(),
            // Le stock compte tous les exemplaires rattachés aux titres actifs.
            'total' => Copy::whereHas('book', fn ($q) => $q->where('archived', false))->count(),
            // Seuls les exemplaires au statut available de titres actifs sont disponibles.
            'available' => Copy::where('status', 'available')->whereHas('book', fn ($q) => $q->where('archived', false))->count(),
            // Un prêt reste en cours tant qu'aucune date de retour n'est enregistrée.
            'loaned' => Loan::whereNull('returned_at')->count(),
            // Un titre actif est indisponible si aucun exemplaire n'est au statut available.
            'unavailable' => Book::where('archived', false)->whereDoesntHave('copies', fn ($q) => $q->where('status', 'available'))->count(),
            // Affiche les huit ajouts les plus récents avec leur catégorie, y compris les titres archivés.
            'latest' => Book::with('category')->latest()->orderByDesc('id')->take(8)->get()
        ]);
    }

    // Affiche le profil de l'utilisateur connecte.
    public function profile()
    {
        return view('profile');
    }

    // Met a jour les informations personnelles et le mot de passe optionnel.
    public function updateProfile(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'first_name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore(auth()->id())], 'current_password' => 'required_with:password|nullable|current_password', 'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()]]);
        unset($d['current_password']);
        if (empty($d['password'])) {
            unset($d['password']);
        }
        $r->user()->update($d);

        return back()->with('success', 'Profil mis à jour.');
    }

    // Recherche et pagine les membres avec leur nombre d'emprunts actifs.
    public function members(Request $r)
    {
        $q = User::withCount(['loans' => fn ($q) => $q->whereNull('returned_at')]);
        if ($r->filled('q')) {
            $term = $r->input('q');
            $q->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('first_name', 'like', "%$term%")->orWhere('email', 'like', "%$term%"));
        }

        return view('admin.members', ['members' => $q->orderBy('name')->paginate(15)->withQueryString()]);
    }

    // Affiche le formulaire d'ajout d'un membre.
    public function create()
    {
        return view('admin.member-form', ['member' => new User]);
    }

    // Affiche le formulaire de modification d'un membre.
    public function edit(User $member)
    {
        return view('admin.member-form', compact('member'));
    }

    // Cree un membre depuis les donnees validees.
    public function store(Request $r)
    {
        $d = $this->data($r, new User);
        $u = new User;
        $u->forceFill($d)->save();

        return redirect()->route('admin.members')->with('success', 'Membre ajouté.');
    }

    // Met a jour un membre en protegeant le dernier acces administrateur courant.
    public function update(Request $r, User $member)
    {
        $d = $this->data($r, $member);
        if ($member->id === auth()->id() && (! $d['active'] || $d['role'] !== 'admin')) {
            throw ValidationException::withMessages(['role' => 'Vous ne pouvez pas retirer votre propre accès administrateur.']);
        }
        $member->forceFill($d)->save();
        if (! $member->active) {
            DB::table('sessions')->where('user_id', $member->id)->delete();
        }

        return redirect()->route('admin.members')->with('success', 'Membre modifié.');
    }

    // Regroupe les regles communes aux formulaires de membre.
    private function data(Request $r, User $u)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'first_name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($u->id)], 'role' => ['required', Rule::in(['lecteur', 'admin'])], 'active' => 'required|boolean', 'password' => [$u->exists ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()]]);
        if (empty($d['password'])) {
            unset($d['password']);
        }

        return $d;
    }

    // Supprime un membre seulement si aucun historique ne le reference.
    public function destroy(User $member)
    {
        if ($member->id === auth()->id()) {
            throw ValidationException::withMessages(['operation' => 'Impossible de supprimer votre propre compte.']);
        }
        if ($member->loans()->exists() || Activity::where('user_id', $member->id)->exists() || BookReservation::where('user_id', $member->id)->exists() || RoomReservation::where('user_id', $member->id)->exists() || Registration::where('user_id', $member->id)->exists()) {
            throw ValidationException::withMessages(['operation' => 'Historique à conserver : désactivez ce membre.']);
        }
        $member->delete();

        return back()->with('success', 'Membre supprimé.');
    }

    // Affiche les notifications paginees de l'utilisateur.
    public function notifications()
    {
        return view('notifications', ['notifications' => auth()->user()->notifications()->paginate(20)]);
    }

    // Marque toutes les notifications non lues comme lues.
    public function readNotifications()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Notifications marquées comme lues.');
    }
}

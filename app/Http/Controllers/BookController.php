<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Services\CirculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    // Construit la liste partagée entre le catalogue lecteur et la gestion des livres côté admin.
    public function index(Request $r)
    {
        $admin = $r->routeIs('admin.*');
        // Charge la catégorie et calcule les deux compteurs pour chaque titre dans la requête.
        $q = Book::with('category')->withCount(['copies', 'copies as available_count' => fn($q) => $q->where('status', 'available')]);
        // Le lecteur voit les titres actifs. L'administrateur peut aussi filtrer les titres archivés.
        if (!$admin) {
            $q->where('archived', false);
        } elseif ($r->filled('status')) {
            $q->where('archived', $r->input('status') === 'archived');
        }
        if ($r->filled('q')) {
            $term = $r->string('q')->toString();
            $q->where(fn($q) => $q->where('title', 'like', "%$term%")->orWhere('author', 'like', "%$term%")->orWhere('isbn', 'like', "%$term%"));
        }
        if ($r->filled('category')) {
            $q->where('category_id', $r->input('category'));
        }
        if ($r->input('availability') === 'available') {
            $q->whereHas('copies', fn($q) => $q->where('status', 'available'));
        }
        if ($r->input('availability') === 'unavailable') {
            $q->whereDoesntHave('copies', fn($q) => $q->where('status', 'available'));
        }
        // Le tri utilise une liste de colonnes autorisées et la pagination conserve les filtres.
        $sort = in_array($r->input('sort'), ['title', 'author', 'created_at']) ? $r->input('sort') : 'title';
        $books = $q->orderBy($sort, $r->input('direction') === 'desc' ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        return view('books.index', compact('books', 'admin') + ['categories' => Category::orderBy('name')->get()]);
    }

    // Affiche les détails du titre que Laravel résout à partir de l'URL.
    // Un lecteur reçoit une page 404 s'il tente d'ouvrir la fiche d'un titre archivé.
    public function show(Book $book)
    {
        abort_if($book->archived && !auth()->user()->isAdmin(), 404);
        $book->load('category', 'copies');

        return view('books.show', compact('book'));
    }

    // Ouvre le formulaire de création à partir d'un modèle Book encore vide.
    public function create()
    {
        return $this->form(new Book);
    }

    // Ouvre le formulaire de modification avec les valeurs du titre ciblé.
    public function edit(Book $book)
    {
        return $this->form($book);
    }

    // Réutilise la même vue Blade pour l'ajout et la modification et lui fournit les catégories.
    private function form(Book $book)
    {
        return view('admin.book-form', compact('book') + ['categories' => Category::all()]);
    }

    // Enregistre un nouveau titre et ses exemplaires, puis revient à la liste avec une confirmation.
    public function store(Request $r)
    {
        $this->save($r, new Book);

        return redirect()->route('admin.books.index')->with('success', 'Livre ajouté avec succès.');
    }

    // Applique les mêmes validations au titre existant et ajuste son stock si la quantité change.
    public function update(Request $r, Book $book)
    {
        $this->save($r, $book);

        return redirect()->route('admin.books.index')->with('success', 'Livre modifié avec succès.');
    }

    // Centralise les règles de validation, l'enregistrement de la fiche et l'ajustement des exemplaires.
    private function save(Request $r, Book $book): void
    {
        // Normalise l'ISBN avant le contrôle d'unicité. En modification, le titre courant est exclu de ce contrôle.
        $r->merge(['isbn' => $r->filled('isbn') ? str_replace(['-', ' '], '', strtoupper($r->input('isbn'))) : null]);
        $data = $r->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'isbn' => [
                'nullable',
                'string',
                Rule::unique('books')->ignore($book->id),
                // Vérifie la clé de contrôle d'un ISBN-10 ou d'un ISBN-13 s'il est renseigné.
                function ($attribute, $value, $fail) {
                    $v = str_replace(['-', ' '], '', strtoupper($value));
                    $ok = false;
                    if (preg_match('/^\d{13}$/', $v)) {
                        // En ISBN-13, les poids alternent entre 1 et 3 et la somme doit être divisible par 10.
                        $sum = 0;
                        for ($i = 0; $i < 13; $i++) {
                            $sum += (int) $v[$i] * ($i % 2 ? 3 : 1);
                        }
                        $ok = $sum % 10 === 0;
                    } elseif (preg_match('/^\d{9}[\dX]$/', $v)) {
                        // En ISBN-10, les poids vont de 10 à 1. X vaut 10 et la somme doit être divisible par 11.
                        $sum = 0;
                        for ($i = 0; $i < 10; $i++) {
                            $sum += ($v[$i] === 'X' ? 10 : (int) $v[$i]) * (10 - $i);
                        }
                        $ok = $sum % 11 === 0;
                    }
                    if (!$ok) {
                        $fail('ISBN invalide (ISBN-10 ou ISBN-13 attendu).');
                    }
                }
            ],
            'year' => 'nullable|integer|min:1|max:' . now()->year,
            'quantity' => 'required|integer|min:0|max:1000',
            'description' => 'nullable|string|max:10000',
            'publisher' => 'nullable|string|max:255',
            'pages' => 'nullable|integer|min:1',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'
        ]);
        // La transaction regroupe les écritures en base. Le verrou protège le titre existant lors des accès concurrents.
        DB::transaction(function () use ($r, $data, $book) {
            if ($book->exists) {
                $book = Book::lockForUpdate()->findOrFail($book->id);
            }
            // La quantité demandée correspond au nombre total de lignes d'exemplaires à conserver ou à créer.
            $quantity = (int) $data['quantity'];
            unset($data['quantity'], $data['cover']);
            $current = $book->exists ? $book->copies()->count() : 0;
            // Une diminution du stock se limite aux exemplaires disponibles sans historique d'emprunt.
            $removable = $book->exists ? $book->copies()->where('status', 'available')->whereDoesntHave('loans')->get() : collect();
            if ($quantity < $current && $current - $quantity > $removable->count()) {
                throw ValidationException::withMessages(['quantity' => 'Quantité inférieure aux exemplaires empruntés, réservés ou liés à un historique.']);
            }
            // Stocke le fichier sur le disque public et conserve son chemin dans la fiche.
            if ($r->hasFile('cover')) {
                $data['cover'] = $r->file('cover')->store('covers', 'public');
            }
            $book->fill($data)->save();
            // Crée un exemplaire avec son propre code pour chaque unité ajoutée au stock.
            for ($i = $current; $i < $quantity; $i++) {
                $book->copies()->create(['code' => 'MUN-' . strtoupper(Str::random(12))]);
            }
            if ($quantity < $current) {
                foreach ($removable->take($current - $quantity) as $c) {
                    $c->delete();
                }
            }
            // Attribue les exemplaires disponibles aux réservations en attente de lecteurs actifs.
            app(CirculationService::class)->allocate($book);
        });
    }

    // Confie l'archivage au service métier pour retirer le titre du catalogue lecteur tout en conservant son historique.
    public function archive(Book $book, CirculationService $circulation)
    {
        $circulation->archive($book);

        return back()->with('success', 'Livre archivé avec succès.');
    }

    // Supprime définitivement un titre sans emprunt lié ni réservation enregistrée.
    public function destroy(Book $book)
    {
        DB::transaction(function () use ($book) {
            $book = Book::lockForUpdate()->findOrFail($book->id);
            // Contrôle aussi les anciens emprunts et les anciennes réservations.
            // Le formulaire invite à archiver le titre quand cet historique doit être conservé.
            if ($book->copies()->whereHas('loans')->exists() || $book->reservations()->exists()) {
                throw ValidationException::withMessages(['operation' => 'Suppression impossible : historique à conserver. Vous pouvez archiver ce livre.']);
            }
            $book->delete();
        });

        return redirect()->route('admin.books.index')->with('success', 'Livre supprimé avec succès.');
    }
}

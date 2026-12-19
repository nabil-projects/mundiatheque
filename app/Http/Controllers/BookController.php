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
    // Affiche le catalogue et applique les filtres de recherche et de disponibilite.
    public function index(Request $r)
    {
        $admin = $r->routeIs('admin.*');
        $q = Book::with('category')->withCount(['copies', 'copies as available_count' => fn($q) => $q->where('status', 'available')]);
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
        $sort = in_array($r->input('sort'), ['title', 'author', 'created_at']) ? $r->input('sort') : 'title';
        $books = $q->orderBy($sort, $r->input('direction') === 'desc' ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        return view('books.index', compact('books', 'admin') + ['categories' => Category::orderBy('name')->get()]);
    }

    // Affiche le detail d'un livre accessible a l'utilisateur courant.
    public function show(Book $book)
    {
        abort_if($book->archived && !auth()->user()->isAdmin(), 404);
        $book->load('category', 'copies');

        return view('books.show', compact('book'));
    }

    // Prepare un formulaire de creation vide.
    public function create()
    {
        return $this->form(new Book);
    }

    // Prepare un formulaire de modification avec le livre existant.
    public function edit(Book $book)
    {
        return $this->form($book);
    }

    // Fournit les categories disponibles au formulaire.
    private function form(Book $book)
    {
        return view('admin.book-form', compact('book') + ['categories' => Category::all()]);
    }

    // Valide et enregistre un nouveau livre.
    public function store(Request $r)
    {
        $this->save($r, new Book);

        return redirect()->route('admin.books.index')->with('success', 'Livre ajouté avec succès.');
    }

    // Valide et met a jour un livre existant.
    public function update(Request $r, Book $book)
    {
        $this->save($r, $book);

        return redirect()->route('admin.books.index')->with('success', 'Livre modifié avec succès.');
    }

    // Centralise la validation, la gestion du stock et l'upload de couverture.
    private function save(Request $r, Book $book): void
    {
        $r->merge(['isbn' => $r->filled('isbn') ? str_replace(['-', ' '], '', strtoupper($r->input('isbn'))) : null]);
        $data = $r->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'isbn' => [
                'nullable',
                'string',
                Rule::unique('books')->ignore($book->id),
                function ($attribute, $value, $fail) {
                    $v = str_replace(['-', ' '], '', strtoupper($value));
                    $ok = false;
                    if (preg_match('/^\d{13}$/', $v)) {
                        $sum = 0;
                        for ($i = 0; $i < 13; $i++) {
                            $sum += (int) $v[$i] * ($i % 2 ? 3 : 1);
                        }
                        $ok = $sum % 10 === 0;
                    } elseif (preg_match('/^\d{9}[\dX]$/', $v)) {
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
        DB::transaction(function () use ($r, $data, $book) {
            if ($book->exists) {
                $book = Book::lockForUpdate()->findOrFail($book->id);
            }
            $quantity = (int) $data['quantity'];
            unset($data['quantity'], $data['cover']);
            $current = $book->exists ? $book->copies()->count() : 0;
            $removable = $book->exists ? $book->copies()->where('status', 'available')->whereDoesntHave('loans')->get() : collect();
            if ($quantity < $current && $current - $quantity > $removable->count()) {
                throw ValidationException::withMessages(['quantity' => 'Quantité inférieure aux exemplaires empruntés, réservés ou liés à un historique.']);
            }
            if ($r->hasFile('cover')) {
                $data['cover'] = $r->file('cover')->store('covers', 'public');
            }
            $book->fill($data)->save();
            for ($i = $current; $i < $quantity; $i++) {
                $book->copies()->create(['code' => 'MUN-' . strtoupper(Str::random(12))]);
            }
            if ($quantity < $current) {
                foreach ($removable->take($current - $quantity) as $c) {
                    $c->delete();
                }
            }
            app(CirculationService::class)->allocate($book);
        });
    }

    // Archive le livre et traite ses reservations actives.
    public function archive(Book $book, CirculationService $circulation)
    {
        $circulation->archive($book);

        return back()->with('success', 'Livre archivé avec succès.');
    }

    // Supprime un livre seulement si aucun historique ne doit etre conserve.
    public function destroy(Book $book)
    {
        DB::transaction(function () use ($book) {
            $book = Book::lockForUpdate()->findOrFail($book->id);
            if ($book->copies()->whereHas('loans')->exists() || $book->reservations()->exists()) {
                throw ValidationException::withMessages(['operation' => 'Suppression impossible : historique à conserver. Vous pouvez archiver ce livre.']);
            }
            $book->delete();
        });

        return redirect()->route('admin.books.index')->with('success', 'Livre supprimé avec succès.');
    }
}

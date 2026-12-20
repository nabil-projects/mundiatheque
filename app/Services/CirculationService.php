<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Copy;
use App\Models\Loan;
use App\Models\User;
use App\Notifications\LibraryNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CirculationService
{
    // Transforme une regle metier echouee en erreur de validation lisible par le formulaire.
    private function require(bool $ok, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['operation' => $message]);
        }
    }

    public function borrow(Book $book, User $user): Loan
    {
        // Verrouille le livre pour eviter de preter le meme exemplaire deux fois.
        return DB::transaction(function () use ($book, $user) {
            $book = Book::lockForUpdate()->findOrFail($book->id);
            $this->expireFor($book);
            $this->require(! $book->archived, 'Livre archivé : emprunt impossible.');
            $ready = $book->reservations()->where('user_id', $user->id)->where('status', 'ready')->first();
            $copy = $ready ? Copy::lockForUpdate()->find($ready->copy_id) : $book->copies()->where('status', 'available')->lockForUpdate()->first();
            $this->require((bool) $copy, 'Aucun exemplaire disponible. Vous pouvez réserver ce livre.');
            $copy->update(['status' => 'loaned']);
            if ($ready) {
                $ready->update(['status' => 'collected']);
            }

            return Loan::create(['user_id' => $user->id, 'copy_id' => $copy->id, 'borrowed_at' => now(), 'due_at' => now()->addDays(config('library.loan_days'))]);
        });
    }

    public function reserve(Book $book, User $user): BookReservation
    {
        // Les reservations sont autorisees uniquement quand tous les exemplaires sont pris.
        return DB::transaction(function () use ($book, $user) {
            $book = Book::lockForUpdate()->findOrFail($book->id);
            $this->expireFor($book);
            $this->require(! $book->archived, 'Livre archivé.');
            $this->require($book->available === 0, 'Un exemplaire est disponible : emprunt direct possible.');
            $this->require(! $book->reservations()->where('user_id', $user->id)->whereIn('status', ['waiting', 'ready'])->exists(), 'Vous avez déjà une réservation en cours.');

            return $book->reservations()->create(['user_id' => $user->id]);
        });
    }

    public function returnLoan(Loan $loan): void
    {
        // Rend l'exemplaire disponible puis attribue la prochaine reservation en attente.
        DB::transaction(function () use ($loan) {
            $book = Book::lockForUpdate()->findOrFail($loan->copy->book_id);
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->require(! $loan->returned_at, 'Cet emprunt est déjà clôturé.');
            $loan->update(['returned_at' => now()]);
            $loan->copy->update(['status' => 'available']);
            $this->allocate($book);
        });
    }

    public function renew(Loan $loan): void
    {
        // Prolonge l'emprunt uniquement si aucune reservation active ne l'attend.
        $renewed = DB::transaction(function () use ($loan) {
            $book = Book::lockForUpdate()->findOrFail($loan->copy->book_id);
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->require(! $loan->returned_at && $loan->due_at->isFuture() && ! $book->archived && $loan->renewals < config('library.max_renewals'), 'Renouvellement non autorisé.');
            $this->expireFor($book);
            if ($book->reservations()->whereIn('status', ['waiting', 'ready'])->whereRelation('user', 'active', true)->exists()) {
                return false;
            }
            $loan->update(['due_at' => $loan->due_at->addDays(config('library.renewal_days')), 'renewals' => $loan->renewals + 1]);

            return true;
        });

        $this->require($renewed, 'Une réservation est en attente pour ce livre.');
    }

    // Marque le titre comme archivé et annule ses réservations actives dans une transaction.
    public function archive(Book $book): void
    {
        DB::transaction(function () use ($book) {
            $book = Book::lockForUpdate()->findOrFail($book->id);
            $book->update(['archived' => true]);

            $reservations = $book->reservations()->with('user')->whereIn('status', ['waiting', 'ready'])->lockForUpdate()->get();
            foreach ($reservations as $reservation) {
                // Une réservation prête bloque un exemplaire. L'annulation le libère et le lecteur est averti.
                if ($reservation->status === 'ready') {
                    $reservation->copy()->where('status', 'held')->update(['status' => 'available']);
                }
                $reservation->update(['status' => 'cancelled']);
                $reservation->user->notify(new LibraryNotice('Votre réservation de « '.$book->title.' » a été annulée car le livre a été archivé.'));
            }
        });
    }

    public function cancel(BookReservation $reservation): void
    {
        // Annule la reservation puis rend l'exemplaire a la file d'attente.
        DB::transaction(function () use ($reservation) {
            $book = Book::lockForUpdate()->findOrFail($reservation->book_id);
            $reservation = BookReservation::lockForUpdate()->findOrFail($reservation->id);
            $this->require(in_array($reservation->status, ['waiting', 'ready']), 'Réservation déjà traitée.');
            if ($reservation->status === 'ready') {
                $reservation->copy?->update(['status' => 'available']);
            }
            $reservation->update(['status' => 'cancelled']);
            $this->allocate($book);
        });
    }

    // Attribue les exemplaires disponibles aux réservations en attente par ordre de création.
    public function allocate(Book $book): void
    {
        if ($book->archived) {
            return;
        }
        while (($copy = $book->copies()->where('status', 'available')->lockForUpdate()->first()) && ($next = $book->reservations()->where('status', 'waiting')->whereRelation('user', 'active', true)->orderBy('id')->lockForUpdate()->first())) {
            // L'exemplaire est mis de côté et le lecteur actif est averti du délai de retrait.
            $copy->update(['status' => 'held']);
            $next->update(['status' => 'ready', 'copy_id' => $copy->id, 'expires_at' => now()->addHours(config('library.pickup_hours'))]);
            $next->user->notify(new LibraryNotice('Votre réservation de « '.$book->title.' » est prête à être retirée.'));
        }
    }

    public function expireFor(Book $book): void
    {
        // Libere les exemplaires dont le delai de retrait est depasse.
        foreach ($book->reservations()->where('status', 'ready')->where('expires_at', '<=', now())->lockForUpdate()->get() as $r) {
            $r->copy?->update(['status' => 'available']);
            $r->update(['status' => 'expired']);
            $r->user->notify(new LibraryNotice('Votre réservation de « '.$book->title.' » a expiré.'));
        }
        $this->allocate($book);
    }

    public function expireAll(): void
    {
        // Traite chaque livre concerne dans sa propre transaction.
        Book::whereHas('reservations', fn ($q) => $q->where('status', 'ready')->where('expires_at', '<=', now()))->each(fn ($b) => DB::transaction(function () use ($b) {
            $this->expireFor(Book::lockForUpdate()->findOrFail($b->id));
        }));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Loan;
use App\Services\CirculationService;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function index(Request $r)
    {
        $q = Loan::with('copy.book', 'user');
        if (! $r->routeIs('admin.*')) {
            $q->where('user_id', $r->user()->id);
        }
        if ($r->input('status') === 'overdue') {
            $q->whereNull('returned_at')->where('due_at', '<', now());
        }
        if ($r->input('status') === 'active') {
            $q->whereNull('returned_at');
        }

        return view('loans', ['loans' => $q->latest()->paginate(15)->withQueryString()]);
    }

    public function borrow(Book $book, CirculationService $s)
    {
        $s->borrow($book, auth()->user());

        return redirect()->route('loans.index')->with('success', 'Emprunt enregistré avec succès.');
    }

    public function renew(Loan $loan, CirculationService $s)
    {
        abort_unless($loan->user_id === auth()->id() || auth()->user()->isAdmin(), 403);
        $s->renew($loan);

        return back()->with('success', 'Emprunt prolongé avec succès.');
    }

    public function returnLoan(Loan $loan, CirculationService $s)
    {
        $s->returnLoan($loan);

        return back()->with('success', 'Retour enregistré avec succès.');
    }

    public function reservations(CirculationService $s)
    {
        $s->expireAll();

        return view('reservations', ['reservations' => BookReservation::with('book')->where('user_id', auth()->id())->latest()->paginate(15)]);
    }

    public function reserve(Book $book, CirculationService $s)
    {
        $s->reserve($book, auth()->user());

        return redirect()->route('reservations.index')->with('success', 'Réservation enregistrée avec succès.');
    }

    public function cancel(BookReservation $reservation, CirculationService $s)
    {
        abort_unless($reservation->user_id === auth()->id(), 403);
        $s->cancel($reservation);

        return back()->with('success', 'Réservation annulée.');
    }
}

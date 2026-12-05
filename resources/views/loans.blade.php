@extends('layout') @section('title', 'Mes emprunts') @section('content')<div class="page-heading">
    <div>
        <h1>{{ request()->routeIs('admin.*') ? 'Emprunts et retours' : 'Mes emprunts' }}</h1>
        <p>Suivez vos livres et leurs échéances.</p>
    </div>
</div>
<form class="filters"><select name="status" aria-label="Filtrer les emprunts">
        <option value="">Tous les emprunts</option>
        <option value="active" @selected(request('status') === 'active')>En cours</option>
        <option value="overdue" @selected(request('status') === 'overdue')>En retard</option>
    </select><button>Filtrer</button></form>
<div class="list">
    @forelse($loans as $loan)
        <article class="panel list-item">
            <div>
                <h2><a href="{{ route('books.show', $loan->copy->book) }}">{{ $loan->copy->book->title }}</a></h2>
                <p>{{ $loan->copy->book->author }} · {{ $loan->copy->code }}</p>
                @if (auth()->user()->isAdmin())
                    <p>{{ $loan->user->first_name }} {{ $loan->user->name }} · {{ $loan->user->email }}</p>
                @endif
                <p>
                    Emprunt : {{ $loan->borrowed_at->format('d/m/Y') }} · Retour prévu :
                    <strong>{{ $loan->due_at->format('d/m/Y') }}</strong></p>
                @if ($loan->returned_at)
                    <p>Retourné le {{ $loan->returned_at->format('d/m/Y') }}</p>
                @endif
            </div>
            <div><span
                    class="status {{ !$loan->returned_at && $loan->due_at->isPast() ? 'status-rejected' : 'status-confirmed' }}">{{ $loan->returned_at ? 'Retourné' : ($loan->due_at->isPast() ? 'En retard' : 'En cours') }}</span>
                @unless ($loan->returned_at)
                    <div class="row">
                        <form method="post" action="{{ route('loans.renew', $loan) }}">@csrf<button
                                class="secondary">Prolonger</button></form>
                        @if (auth()->user()->isAdmin())
                            <form method="post" action="{{ route('admin.loans.return', $loan) }}"
                                data-confirm="Enregistrer le retour de cet exemplaire ?">@csrf<button>Enregistrer le
                                    retour</button></form>
                        @endif
                    </div>
                @endunless
            </div>
    </article>@empty<div class="empty">Aucun emprunt à afficher.</div>
    @endforelse
</div>{{ $loans->links('pagination::simple-default') }}@endsection

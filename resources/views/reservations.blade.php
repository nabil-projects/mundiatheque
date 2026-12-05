@extends('layout') @section('title', 'Mes réservations') @section('content')<h1>
    Mes réservations de livres</h1>
<p class="muted">Retrouvez votre position et les ouvrages prêts à être retirés.</p>
<div class="list">
    @forelse($reservations as $r)
        <article class="panel list-item">
            <div>
                <h2><a href="{{ route('books.show', $r->book) }}">{{ $r->book->title }}</a></h2>
                <p>{{ $r->book->author }}</p><x-status :value="$r->status" />
                @if ($r->position)
                    <p>Position {{ $r->position }} dans la file d'attente</p>
                    @endif @if ($r->status === 'ready')
                        <p>À récupérer avant le {{ $r->expires_at->format('d/m/Y à H:i') }}</p><a
                            href="{{ route('books.show', $r->book) }}">Retirer mon exemplaire</a>
                    @endif
            </div>
            @if (in_array($r->status, ['waiting', 'ready']))
                <form method="post" action="{{ route('reservations.cancel', $r) }}"
                    data-confirm="Annuler cette réservation ?">@csrf @method('DELETE')<button
                        class="secondary">Annuler</button></form>
            @endif
        </article>
    @empty<div class="empty">Aucune réservation.</div>
    @endforelse
</div>{{ $reservations->links('pagination::simple-default') }}@endsection

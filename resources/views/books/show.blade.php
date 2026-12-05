@extends('layout') @section('title', $book->title) @section('content')<a class="back-link"
    href="{{ route('books.index') }}">
    ← Retour au catalogue</a>
<section class="book-detail panel">
    <div class="detail-cover">
        @if ($book->cover)
        <img src="{{ asset('storage/' . $book->cover) }}" alt="Couverture de {{ $book->title }}">@else<div
                class="typographic-cover cover-{{ $book->id % 5 }}">
                <span>{{ $book->author }}</span><strong>{{ $book->title }}</strong><span>MUNDIAPOLIS<br>BIBLIOTHÈQUE</span>
            </div>
        @endif
    </div>
    <div>
        <h1>{{ $book->title }}</h1>
        <p class="author">par {{ $book->author }}</p><x-status :value="$book->archived ? 'archived' : ($book->available ? 'available' : 'unavailable')" /><span
            class="category">{{ $book->category->name }}</span>
        <h2>Description</h2>
        <p>{{ $book->description ?: 'Aucune description renseignée.' }}</p>
        <dl class="details">
            <div>
                <dt>ISBN</dt>
                <dd>{{ $book->isbn ?: 'Non renseigné' }}</dd>
            </div>
            <div>
                <dt>Année de publication</dt>
                <dd>{{ $book->year ?: 'Non renseignée' }}</dd>
            </div>
            <div>
                <dt>Éditeur</dt>
                <dd>{{ $book->publisher ?: 'Non renseigné' }}</dd>
            </div>
            <div>
                <dt>Pages</dt>
                <dd>{{ $book->pages ?: 'Non renseigné' }}</dd>
            </div>
            <div>
                <dt>Exemplaires</dt>
                <dd>{{ $book->available }} disponibles / {{ $book->copies->count() }} au total</dd>
            </div>
        </dl>
        @unless ($book->archived)
            <div class="row">
                <form method="post" action="{{ route('books.borrow', $book) }}">@csrf<button>Emprunter / Retirer</button>
                </form>
                <form method="post" action="{{ route('books.reserve', $book) }}">@csrf<button class="secondary"
                        @disabled($book->available > 0)>Réserver</button></form>
            </div>
            @endunless @if (auth()->user()->isAdmin())
                <div class="admin-actions"><a class="button secondary" href="{{ route('admin.books.edit', $book) }}">Gérer
                        le livre</a>
                    <form method="post" action="{{ route('admin.books.archive', $book) }}"
                        data-confirm="Archiver ce livre ?">@csrf<button class="secondary">Archiver</button></form>
                    <form method="post" action="{{ route('admin.books.destroy', $book) }}"
                        data-confirm="Confirmer la suppression définitive de ce livre ?">@csrf @method('DELETE')<button
                            class="danger">Supprimer</button></form>
                </div>
                <h2>Exemplaires physiques</h2>
                <ul>
                    @foreach ($book->copies as $copy)
                        <li>{{ $copy->code }} · {{ $copy->condition }} · {{ $statuses[$copy->status] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
</section>@endsection

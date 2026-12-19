@extends('layout') @section('title', $admin ? 'Gestion des livres' : 'Catalogue') @section('content')
<div class="page-heading">
    <div>
        <h1>{{ $admin ? 'Gestion des livres' : 'Catalogue' }}</h1>
        <p>Découvrez notre collection de livres</p>
    </div>
    @if ($admin)
        <a class="button" href="{{ route('admin.books.create') }}">Ajouter un livre</a>
    @endif
</div>
<form class="filters" method="get">
    <div class="search"><label class="sr-only" for="q">Rechercher</label><input id="q" name="q"
            value="{{ request('q') }}" placeholder="Rechercher par titre, auteur ou ISBN…"></div><select
        name="category" aria-label="Catégorie">
        <option value="">Toutes les catégories</option>
        @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
    <select name="availability" aria-label="Disponibilité">
        <option value="">Toutes les disponibilités</option>
        <option value="available" @selected(request('availability') === 'available')>Disponible</option>
        <option value="unavailable" @selected(request('availability') === 'unavailable')>Indisponible</option>
    </select>
    @if ($admin)
        <select name="status" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="active" @selected(request('status') === 'active')>Actif</option>
            <option value="archived" @selected(request('status') === 'archived')>Archivé</option>
        </select>
    @endif
    <select name="sort" aria-label="Trier par">
        <option value="title" @selected(request('sort') === 'title')>Titre</option>
        <option value="author" @selected(request('sort') === 'author')>Auteur</option>
        <option value="created_at" @selected(request('sort') === 'created_at')>Date d'ajout</option>
    </select><select name="direction" aria-label="Ordre">
        <option value="asc">Croissant</option>
        <option value="desc" @selected(request('direction') === 'desc')>Décroissant</option>
    </select><button>Rechercher</button><a class="reset" href="{{ url()->current() }}">Réinitialiser les filtres</a>
</form>
<p class="muted result-count">{{ $books->total() }} ouvrage(s)</p>
@if ($admin)
    <div class="table-wrap panel">
        <table>
            <thead>
                <tr>
                    <th>Référence</th>
                    <th><a
                            href="{{ request()->fullUrlWithQuery(['sort' => 'title', 'direction' => request('direction') === 'asc' ? 'desc' : 'asc']) }}">Titre
                            ↕</a></th>
                    <th>Auteur</th>
                    <th>Catégorie</th>
                    <th>Exemplaires</th>
                    <th>Disponibilité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                    <tr>
                        <td>MUN-{{ $book->id }}</td>
                        <td><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a>
                            @if ($book->archived)
                                <span class="status">Archivé</span>
                            @endif
                        </td>
                        <td>{{ $book->author }}</td>
                        <td>{{ $book->category->name }}</td>
                        <td>{{ $book->available_count }} disponibles / {{ $book->copies_count }}</td>
                        <td><x-status :value="$book->available_count ? 'available' : 'unavailable'" /></td>
                        <td><a href="{{ route('admin.books.edit', $book) }}">Modifier</a></td>
                </tr>@empty<tr>
                        <td colspan="7">Aucun livre ne correspond à votre recherche.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@else<div class="book-grid">
        @forelse($books as $book)
            <article class="book-card"><a class="book-cover" href="{{ route('books.show', $book) }}">
                    @if ($book->cover)
                    <img src="{{ asset('storage/' . $book->cover) }}" alt="Couverture de {{ $book->title }}">@else
                        <div class="typographic-cover cover-{{ $book->id % 5 }}">
                            <span>{{ $book->author }}</span><strong>{{ $book->title }}</strong><span>MUNDIAPOLIS<br>BIBLIOTHÈQUE</span>
                        </div>
                    @endif
                </a>
                <div class="book-info">
                    <h2><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a></h2>
                    <p>{{ $book->author }}</p><span
                        class="category">{{ $book->category->name }}</span><small>{{ $book->year }}</small><x-status
                        :value="$book->available_count ? 'available' : 'unavailable'" /><a class="detail-link" href="{{ route('books.show', $book) }}">Voir détails
                        <span aria-hidden="true">→</span></a>
                </div>
        </article>@empty<div class="empty">
                <h2>{{ request()->hasAny(['q', 'category', 'availability']) ? 'Aucun livre ne correspond à votre recherche.' : 'Aucun livre disponible dans le catalogue pour le moment.' }}
                </h2><a href="{{ route('books.index') }}">Réinitialiser les filtres</a>
            </div>
        @endforelse
    </div>
@endif
@if ($admin)
    {{ $books->links('pagination::simple-default') }}
@else
    {{ $books->onEachSide(1)->links('books.pagination') }}
@endif
@endsection

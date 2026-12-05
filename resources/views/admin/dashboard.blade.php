@extends('layout') @section('title', 'Tableau de bord') @section('content')<div class="page-heading">
    <div>
        <h1>Tableau de bord</h1>
        <p>Une vue d'ensemble de votre bibliothèque.</p>
    </div><a class="button" href="{{ route('admin.books.create') }}">Ajouter un livre</a>
</div>
<div class="stats">
    @foreach (['Titres actifs' => $titles, 'Exemplaires au total' => $total, 'Exemplaires disponibles' => $available, 'Emprunts en cours' => $loaned, 'Titres indisponibles' => $unavailable] as $label => $value)
        <article class="panel"><span>{{ $label }}</span><strong>{{ $value }}</strong></article>
    @endforeach
</div>
<h2>Derniers livres ajoutés</h2>
<div class="panel table-wrap">
    <table>
        <thead>
            <tr>
                <th>Référence</th>
                <th>Titre</th>
                <th>Auteur</th>
                <th>Catégorie</th>
                <th>Ajouté le</th>
                <th>Disponibilité</th>
            </tr>
        </thead>
        <tbody>
            @forelse($latest as $b)
                <tr>
                    <td>MUN-{{ $b->id }}</td>
                    <td><a href="{{ route('books.show', $b) }}">{{ $b->title }}</a></td>
                    <td>{{ $b->author }}</td>
                    <td>{{ $b->category->name }}</td>
                    <td>{{ $b->created_at->format('d/m/Y') }}</td>
                    <td>{{ $b->available }} disponible(s) @if ($b->archived)
                            · Archivé
                        @endif
                    </td>
            </tr>@empty<tr>
                    <td colspan="6">Aucun livre disponible.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>@endsection

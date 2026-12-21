@extends('layout') @section('title', 'Activités et événements') @section('content')<div class="page-heading">
    <div>
        <h1>Activités & Événements</h1>
        <p>Participez à la vie de la bibliothèque.</p>
    </div>
    <div class="row"><a class="button secondary" href="{{ route('activities.mine') }}">Mes activités</a>
        @if (auth()->user()->isAdmin())
            <a class="button" href="{{ route('admin.activities.create') }}">Ajouter un événement</a>
        @endif
    </div>
</div>
<form method="GET" class="filters"><input name="q" value="{{ request('q') }}" placeholder="Rechercher une activité…"
        aria-label="Titre de l'activité"><select name="kind" aria-label="Type">
        <option value="">Tous les types</option>
        <option value="event" @selected(request('kind') === 'event')>Événements officiels</option>
        <option value="proposal" @selected(request('kind') === 'proposal')>Propositions d'activités</option>
    </select><select name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        @foreach (['pending', 'open', 'closed', 'planned', 'full', 'archived', 'rejected'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $statuses[$s] }}</option>
        @endforeach
    </select>
    <select name="sort" aria-label="Tri">
        <option value="date">Plus récents</option>
        <option value="votes" @selected(request('sort') === 'votes')>Nombre de votes</option>
    </select><button type="submit" class="button">Rechercher</button>
</form>
<details class="panel propose">
    <summary>Proposer une activité</summary>
    <form method="post" action="{{ route('activities.propose') }}">@csrf<x-field name="title"
            label="Titre de l'activité" required /><x-field name="description" label="Description" type="textarea"
            required /><button>Envoyer la proposition</button></form>
</details>
<div class="list">
    @forelse($activities as $a)
        <article class="panel list-item">
            <div><span class="category">{{ $a->kind === 'event' ? 'Événement officiel' : "Proposition d'activité" }}</span>
                <h2><a href="{{ route('activities.show', $a) }}">{{ $a->title }}</a></h2>
                <p>{{ Str::limit($a->description, 160) }}</p>
                @if ($a->kind === 'event')
                    <p>{{ $a->starts_at?->format('d/m/Y à H:i') }} · {{ $a->room?->name ?? $a->location }} ·
                    {{ $a->places }} place(s) libre(s) / {{ $a->capacity }}</p>@else<p>Par
                        {{ $a->user->first_name }} {{ $a->user->name }} · {{ $a->votes_count }} vote(s) · Clôture :
                        {{ $a->vote_deadline?->format('d/m/Y H:i') ?? 'En attente de modération' }}</p>
                @endif
            </div>
            <div><x-status :value="$a->status" /><a class="button secondary"
                    href="{{ route('activities.show', $a) }}">Voir détails</a></div>
    </article>@empty<div class="empty">Aucun événement disponible pour le moment.</div>
    @endforelse
</div>{{ $activities->links('pagination::simple-default') }}@endsection

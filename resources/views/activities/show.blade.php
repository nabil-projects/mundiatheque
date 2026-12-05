@extends('layout') @section('title', $activity->title) @section('content')<a class="back-link"
    href="{{ route('activities.index') }}">
    ← Toutes les activités</a>
<section class="panel reading"><x-status :value="$activity->status" />
    <h1>{{ $activity->title }}</h1>
    <p>{{ $activity->description }}</p>
    @if ($activity->kind === 'proposal')
        <p>Auteur : {{ $activity->user->first_name }} {{ $activity->user->name }}</p>
        <p>{{ $activity->votes()->count() }} vote(s) · Date limite :
            {{ $activity->vote_deadline?->format('d/m/Y H:i') ?? 'Non définie' }}</p>
        @if ($activity->status === 'open' && $activity->vote_deadline?->isFuture())
            <form method="post" action="{{ route('activities.vote', $activity) }}">@csrf<button>Voter</button></form>
            @endif @if (auth()->user()->isAdmin())
                <h2>Modération</h2>
                <form method="post" action="{{ route('admin.activities.moderate', $activity) }}"
                    data-confirm="Confirmer cette décision de modération ?">@csrf<select name="status"
                        aria-label="Décision">
                        <option value="open">Ouvrir au vote</option>
                        <option value="archived">Archiver</option>
                        <option value="rejected">Rejeter</option>
                    </select><x-field name="vote_deadline" label="Date limite de vote (requise à l'ouverture)"
                        type="datetime-local" :value="$activity->vote_deadline?->format('Y-m-d\TH:i')" /><button>Enregistrer la décision</button></form>
                <p><a class="button secondary" href="{{ route('admin.activities.edit', $activity) }}">Convertir en
                        événement officiel</a></p>
        @endif @else<dl class="details">
                <div>
                    <dt>Date</dt>
                    <dd>{{ $activity->starts_at->format('d/m/Y à H:i') }} – {{ $activity->ends_at->format('H:i') }}
                    </dd>
                </div>
                <div>
                    <dt>Lieu</dt>
                    <dd>{{ $activity->room?->name ?? $activity->location }}</dd>
                </div>
                <div>
                    <dt>Places</dt>
                    <dd>{{ $activity->places }} disponibles / {{ $activity->capacity }}</dd>
                </div>
            </dl>
            @if ($activity->registration_open && $activity->starts_at->isFuture())
                <form method="post" action="{{ route('activities.register', $activity) }}">
                    @csrf<button>{{ $activity->places ? "S'inscrire" : "Rejoindre la liste d'attente" }}</button></form>
                @endif @if (auth()->user()->isAdmin())
                    <h2>Suivi des inscriptions</h2>
                    <p>{{ $activity->registrations->where('status', 'confirmed')->count() }} inscrit(s) · Taux de
                        remplissage {{ round((100 * ($activity->capacity - $activity->places)) / max(1, $activity->capacity)) }}
                        % · {{ $activity->registrations->where('status', 'waiting')->count() }} en attente</p>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Participant</th>
                                    <th>E-mail</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activity->registrations->where('status', '!=', 'cancelled')->sortBy('queued_at') as $r)
                                    <tr>
                                        <td>{{ $r->user->first_name }} {{ $r->user->name }}</td>
                                        <td>{{ $r->user->email }}</td>
                                        <td><x-status :value="$r->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="admin-actions"><a class="button secondary"
                            href="{{ route('admin.activities.edit', $activity) }}">Modifier</a>
                        <form method="post" action="{{ route('admin.activities.destroy', $activity) }}"
                            data-confirm="Supprimer cet événement et notifier les participants ?">@csrf
                            @method('DELETE')<button class="danger">Supprimer</button></form>
                    </div>
                @endif
            @endif
</section>@endsection

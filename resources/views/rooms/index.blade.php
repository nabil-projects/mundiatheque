@extends('layout') @section('title', 'Réservation des salles') @section('content')<div class="page-heading">
    <div>
        <h1>Réservation des salles</h1>
        <p>Un espace pour étudier, travailler et échanger.</p>
    </div>
    <div class="row"><a class="button secondary" href="{{ route('rooms.reservations') }}">Mes réservations</a>
        @if (auth()->user()->isAdmin())
            <a class="button" href="{{ route('admin.rooms.create') }}">Ajouter une salle</a>
        @endif
    </div>
</div>
<form class="filters"><x-field name="date" label="Consulter les créneaux du" type="date" :value="$date"
        required /><button>Consulter</button></form>
<div class="room-grid">
    @forelse($rooms as $room)
        <article class="panel">
            <h2>{{ $room->name }}</h2>
            <p>Capacité : {{ $room->capacity }} personnes</p>
            <p>{{ $room->equipment }}</p><x-status :value="$room->status" />
            <h3>Créneaux occupés le {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</h3>
            <ul>
                @forelse($room->reservations as $slot)
                <li>{{ $slot->starts_at->format('H:i') }} – {{ $slot->ends_at->format('H:i') }}</li>@empty<li>Aucune
                        réservation confirmée.</li>
                @endforelse
            </ul>
            @if ($room->status === 'active')
                <details>
                    <summary class="button">Réserver</summary>
                    <form method="post" action="{{ route('rooms.request', $room) }}">@csrf<x-field name="starts_at"
                            :id="'starts-' . $room->id" label="Début" type="datetime-local" :value="$date . 'T09:00'" required /><x-field
                            name="ends_at" :id="'ends-' . $room->id" label="Fin" type="datetime-local" :value="$date . 'T10:00'"
                            required /><x-field name="participants" :id="'participants-' . $room->id" label="Nombre de participants"
                            type="number" value="1" min="1" :max="$room->capacity" required /><button>Envoyer la
                            demande</button></form>
                </details>
                @endif @if (auth()->user()->isAdmin())
                    <div class="admin-actions"><a href="{{ route('admin.rooms.edit', $room) }}">Modifier /
                            Maintenance</a>
                        <form method="post" action="{{ route('admin.rooms.destroy', $room) }}"
                            data-confirm="Confirmer la suppression de cette salle ?">@csrf @method('DELETE')<button
                                class="text-button danger-text">Supprimer</button></form>
                    </div>
                @endif
        </article>
    @empty<div class="empty">Aucune salle enregistrée.</div>
    @endforelse
</div>@endsection

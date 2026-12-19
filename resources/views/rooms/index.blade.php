@extends('layout') @section('title', 'Réservation des salles') @section('content')<div class="page-heading">
    <div>
        <h1>Réservation des salles</h1>
        <p>Un espace pour étudier, travailler et échanger.</p>
    </div>
    <div class="row"><a class="button secondary" href="{{ route('reservations.index') }}">Mes réservations</a>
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
            <p>{{ $room->equipment }}</p>
            @if ($room->status !== 'active')
                <x-status :value="$room->status" />
            @endif
            <h3>Planning du {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</h3>
            <ul>
                @forelse($room->reservations->where('status', 'confirmed') as $slot)
                    <li>
                        {{ $slot->starts_at->format($slot->starts_at->isSameDay($date) ? 'H:i' : 'd/m H:i') }} –
                        {{ $slot->ends_at->format($slot->ends_at->isSameDay($date) ? 'H:i' : 'd/m H:i') }}
                        @if ($slot->user_id === auth()->id())
                            Votre réservation <x-status value="confirmed" />
                        @else
                            <span class="status">Réservé</span>
                        @endif
                    </li>
                @empty
                    <li>Aucune réservation confirmée.</li>
                @endforelse
                @foreach ($room->reservations->where('status', 'pending') as $slot)
                    <li>Votre demande du {{ $slot->starts_at->format('d/m à H:i') }} au {{ $slot->ends_at->format('d/m à H:i') }}
                        <x-status value="pending" />
                    </li>
                @endforeach
            </ul>
            @if ($room->status === 'active')
                @php($retry = old('requested_room') == $room->id)
                <details @if ($retry) open @endif>
                    <summary class="button">Réserver</summary>
                    <form method="post" action="{{ route('rooms.request', $room) }}">
                        @csrf
                        <input type="hidden" name="requested_room" value="{{ $room->id }}">
                        @foreach (['start' => 'Début', 'end' => 'Fin'] as $key => $label)
                            <div class="slot-fields">
                                <div class="field">
                                    <label for="{{ $key }}-date-{{ $room->id }}">{{ $label }} · Date</label>
                                    <input type="date" name="{{ $key }}_date" id="{{ $key }}-date-{{ $room->id }}"
                                        value="{{ $retry ? old($key.'_date') : $date }}" min="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="field">
                                    <label for="{{ $key }}-time-{{ $room->id }}">{{ $label }} · Heure (24 h)</label>
                                    <input type="text" name="{{ $key }}_time" id="{{ $key }}-time-{{ $room->id }}"
                                        value="{{ $retry ? old($key.'_time') : ($key === 'start' ? '09:00' : '10:00') }}"
                                        pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" placeholder="HH:MM"
                                        title="Heure de 00:00 à 23:59, par exemple 14:30" required>
                                </div>
                            </div>
                            @if ($retry)
                                @error($key.'s_at') <p class="field-error">{{ $message }}</p> @enderror
                            @endif
                        @endforeach
                        <div class="field">
                            <label for="participants-{{ $room->id }}">Nombre de participants</label>
                            <input name="participants" id="participants-{{ $room->id }}" type="number"
                                value="{{ $retry ? old('participants') : 1 }}" min="1" max="{{ $room->capacity }}" required>
                        </div>
                        <p class="muted">Le créneau est réservé après validation par l’administration.</p>
                        <button>Envoyer la demande</button>
                    </form>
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

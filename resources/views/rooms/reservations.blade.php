@extends('layout') @section('title', 'Planning des salles') @section('content')<h1>
    {{ $admin ? 'Planning et demandes de réservation' : 'Mes réservations de salles' }}</h1>
<form class="filters"><select name="room_id" aria-label="Salle">
        <option value="">Toutes les salles</option>
        @foreach ($rooms as $room)
            <option value="{{ $room->id }}" @selected(request('room_id') == $room->id)>{{ $room->name }}</option>
        @endforeach
    </select>
    <select name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        @foreach (['pending', 'confirmed', 'rejected', 'cancelled'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $statuses[$s] }}</option>
        @endforeach
    </select>
    @if ($admin)
        <x-field name="user_id" label="Référence client" type="number" :value="request('user_id')" /><select name="view"
            aria-label="Vue">
            <option value="list">Liste</option>
            @foreach (['day' => 'Jour', 'week' => 'Semaine', 'month' => 'Mois'] as $v => $l)
                <option value="{{ $v }}" @selected(request('view') === $v)>Calendrier : {{ $l }}
                </option>
            @endforeach
        </select>
        <x-field name="date" label="Date du calendrier" type="date" :value="request('date', now()->toDateString())" />
    @endif
    <x-field name="from" label="Du" type="date" :value="request('from')" />
    <x-field name="to" label="Au" type="date" :value="request('to')" /><button>Filtrer</button><a
        href="{{ url()->current() }}">Réinitialiser</a>
</form>
@if ($calendar)
    <div class="calendar-grid calendar-{{ $calendarView }}" aria-label="Calendrier des réservations">
        @foreach ($calendarDays as $day)
            <section class="calendar-day-cell">
                <h2>{{ $day->locale('fr')->translatedFormat('l d/m') }}</h2>
                @forelse($reservations->filter(fn($r)=>$r->starts_at->lt($day->copy()->addDay())&&$r->ends_at->gt($day)) as $r)
                    @include('rooms.reservation-card')
                @empty<p class="muted">Aucune réservation</p>
                @endforelse
            </section>
        @endforeach
    </div>
@else
    <div class="list">
        @forelse($reservations as $r)
            @include('rooms.reservation-card')@empty
            <div class="empty">Aucune réservation pour ces critères.</div>
        @endforelse
    </div>
    {{ $reservations->links('pagination::simple-default') }}
@endif @endsection

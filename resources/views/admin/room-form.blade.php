@extends('layout') @section('title', 'Gestion de salle') @section('content')<section class="panel reading">
    <h1>{{ $room->exists ? 'Modifier la salle' : 'Ajouter une salle' }}</h1>
    <form method="post" action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}">@csrf
        @if ($room->exists)
            @method('PUT')
        @endif
        <x-field name="name" label="Nom de la salle" :value="$room->name" required /><x-field name="capacity"
            label="Capacité maximale" type="number" min="1" :value="$room->capacity" required /><x-field name="equipment"
            label="Équipements" type="textarea" :value="$room->equipment" />
        <div class="field"><label for="status">Statut</label><select id="status" name="status">
                <option value="active" @selected(old('status', $room->status) === 'active')>Active</option>
                <option value="maintenance" @selected(old('status', $room->status) === 'maintenance')>Maintenance</option>
            </select></div>
        <div class="row"><button>Enregistrer</button><a href="{{ route('rooms.index') }}">Annuler</a></div>
    </form>
</section>@endsection

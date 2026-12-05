@extends('layout') @section('title', 'Gestion des événements') @section('content')<section class="panel reading">
    <h1>{{ $activity->exists ? ($activity->kind === 'proposal' ? 'Convertir la proposition' : 'Modifier l’événement') : 'Ajouter un événement' }}
    </h1>
    <form method="post"
        action="{{ $activity->exists ? route('admin.activities.update', $activity) : route('admin.activities.store') }}">@csrf
        @if ($activity->exists)
            @method('PUT')
        @endif
        <x-field name="title" label="Titre" :value="$activity->title" required /><x-field name="description" label="Description"
            type="textarea" :value="$activity->description" required />
        <div class="form-grid"><x-field name="starts_at" label="Début" type="datetime-local" :value="$activity->starts_at?->format('Y-m-d\TH:i')"
                required /><x-field name="ends_at" label="Fin" type="datetime-local" :value="$activity->ends_at?->format('Y-m-d\TH:i')" required />
            <div class="field"><label for="room_id">Salle de la bibliothèque</label><select name="room_id"
                    id="room_id">
                    <option value="">Lieu extérieur / autre</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected(old('room_id', $activity->room_id) == $room->id)>{{ $room->name }}
                            ({{ $room->capacity }} places)</option>
                    @endforeach
                </select>
            </div><x-field name="location" label="Lieu (obligatoire sans salle)" :value="$activity->location" /><x-field
                name="capacity" label="Nombre maximum de places" type="number" min="1" :value="$activity->capacity"
                required />
            <div class="field"><label for="registration_open">Inscriptions</label><select name="registration_open"
                    id="registration_open">
                    <option value="1" @selected(old('registration_open', $activity->registration_open ?? true))>Ouvertes</option>
                    <option value="0" @selected(old('registration_open', $activity->registration_open ?? true) == 0)>Fermées</option>
                </select></div>
        </div>
        @if ($activity->exists && $activity->kind === 'proposal')
            <p>Seuil de conversion : {{ config('library.vote_threshold') }} votes. Votes actuels :
                {{ $activity->votes()->count() }}.</p><label class="checkbox"><input type="checkbox" name="manual"
                    value="1" @checked(old('manual'))> Je confirme la validation manuelle si le seuil n'est
                pas atteint.</label>
        @endif
        <div class="row"><button>Enregistrer</button><a href="{{ route('activities.index') }}">Annuler</a></div>
    </form>
</section>@endsection

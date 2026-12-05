@extends('layout') @section('title', 'Gestion de membre') @section('content')<section class="panel reading">
    <h1>{{ $member->exists ? 'Modifier le membre' : 'Ajouter un membre' }}</h1>
    <form method="post"
        action="{{ $member->exists ? route('admin.members.update', $member) : route('admin.members.store') }}">@csrf
        @if ($member->exists)
            @method('PUT')
        @endif
        <x-field name="name" label="Nom" :value="$member->name" required /><x-field name="first_name" label="Prénom"
            :value="$member->first_name" required /><x-field name="email" label="E-mail" type="email" :value="$member->email"
            required />
        <div class="form-grid">
            <div class="field"><label for="role">Rôle</label><select id="role" name="role">
                    <option value="lecteur" @selected(old('role', $member->role) === 'lecteur')>Lecteur</option>
                    <option value="admin" @selected(old('role', $member->role) === 'admin')>Administrateur</option>
                </select></div>
            <div class="field"><label for="active">Statut</label><select id="active" name="active">
                    <option value="1" @selected(old('active', $member->active ?? true))>Actif</option>
                    <option value="0" @selected(old('active', $member->active ?? true) == 0)>Inactif</option>
                </select></div>
        </div><x-field name="password" label="Mot de passe (laisser vide pour conserver)" type="password"
            :required="!$member->exists" autocomplete="new-password" /><x-field name="password_confirmation"
            label="Confirmation du mot de passe" type="password"
            autocomplete="new-password" /><button>Enregistrer</button>
    </form>
</section>@endsection

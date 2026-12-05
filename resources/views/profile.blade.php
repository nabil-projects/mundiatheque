@extends('layout') @section('title', 'Mon profil') @section('content')<section class="panel reading">
    <h1>Mon profil</h1>
    <form method="post" action="{{ route('profile') }}">@csrf @method('PUT')<div class="form-grid"><x-field
                name="name" label="Nom" :value="auth()->user()->name" required /><x-field name="first_name" label="Prénom"
                :value="auth()->user()->first_name" required /></div><x-field name="email" label="Adresse e-mail" type="email"
            :value="auth()->user()->email" required />
        <h2>Changer mon mot de passe</h2><x-field name="current_password" label="Mot de passe actuel" type="password"
            autocomplete="current-password" /><x-field name="password" label="Nouveau mot de passe" type="password"
            autocomplete="new-password" /><x-field name="password_confirmation" label="Confirmation" type="password"
            autocomplete="new-password" /><button>Enregistrer les modifications</button>
    </form>
</section>@endsection

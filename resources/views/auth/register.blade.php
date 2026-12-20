@extends('layout')
@section('title', 'Créer un compte')

@section('content')
// mohammede erraoui
<section class="auth-layout">
    <div class="auth-art">
        <img src="{{ asset('images/campus-nouaceur.jpg') }}" alt="Façade de l’université Mundiapolis sur le campus de Nouaceur">
        <h2>Bienvenue à la Bibliothèque</h2>
        <p>Votre catalogue, vos emprunts et de nouvelles lectures, dans un seul espace.</p>
    </div>

    <div class="panel auth-form">
        <span class="auth-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">
                <path d="M12 5.5C8.8 3.7 5.5 3.7 2 5v15c3.5-1.3 6.8-1.3 10 .5 3.2-1.8 6.5-1.8 10-.5V5c-3.5-1.3-6.8-1.3-10 .5Z" />
                <path d="M12 5.5v15M5 8h4M5 11h4M15 8h4M15 11h4" />
            </svg>
        </span>

        <h1>Créer un compte</h1>
        <p class="muted">Renseignez les informations ci-dessous.</p>

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="form-grid">
                <x-field name="name" label="Nom" required autocomplete="family-name" />
                <x-field name="first_name" label="Prénom" required autocomplete="given-name" />
            </div>

            <x-field name="email" label="Adresse e-mail" type="email" :value="request('email')" required autocomplete="email" />
            <x-field name="password" label="Mot de passe" type="password" required autocomplete="new-password" />
            <button class="text-button reveal-password" type="button">Afficher le mot de passe</button>

            <p class="hint">Au moins 8 caractères, une lettre et un chiffre.</p>
            <x-field name="password_confirmation" label="Confirmation du mot de passe" type="password" required autocomplete="new-password" />

            <button class="full" type="submit">Créer un compte</button>
        </form>

        <p class="auth-link">
            <a href="{{ route('login') }}">Retour à la connexion</a>
        </p>
    </div>
</section>
@endsection
@extends('layout') @section('title', ['login' => 'Connexion', 'register' => 'Créer un compte', 'forgot' => 'Mot de passe
oublié', 'reset' => 'Nouveau mot de passe'][$mode]) @section('content')
    <section class="auth-layout">
        <div class="auth-art"><img src="{{ asset('images/campus-nouaceur.jpg') }}" alt="Façade de l’université Mundiapolis sur le campus de Nouaceur">
            <h2>Bienvenue à la Bibliothèque</h2>
            <p>Votre catalogue, vos emprunts et de nouvelles lectures, dans un seul espace.</p>
        </div>
        <div class="panel auth-form"><span class="auth-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="30"
                    height="30" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"
                    aria-hidden="true">
                    <path
                        d="M12 5.5C8.8 3.7 5.5 3.7 2 5v15c3.5-1.3 6.8-1.3 10 .5 3.2-1.8 6.5-1.8 10-.5V5c-3.5-1.3-6.8-1.3-10 .5Z" />
                    <path d="M12 5.5v15M5 8h4M5 11h4M15 8h4M15 11h4" />
                </svg></span>
            <h1>{{ ['login' => 'Connexion', 'register' => 'Créer un compte', 'forgot' => 'Mot de passe oublié ?', 'reset' => 'Nouveau mot de passe'][$mode] }}
            </h1>
            <p class="muted">
                {{ $mode === 'login' ? 'Accédez à votre espace' : ($mode === 'forgot' ? 'Entrez votre adresse e-mail pour recevoir un lien de réinitialisation.' : 'Renseignez les informations ci-dessous.') }}
            </p>
            <form method="post"
                action="{{ $mode === 'reset' ? route('password.update') : ($mode === 'forgot' ? route('password.email') : url()->current()) }}">
                @csrf
                @if ($mode === 'register')
                    <div class="form-grid"><x-field name="name" label="Nom" required
                            autocomplete="family-name" /><x-field name="first_name" label="Prénom" required
                            autocomplete="given-name" /></div>
                @endif
                <x-field name="email" label="Adresse e-mail" type="email" :value="request('email')" required
                    autocomplete="email" />
                @if ($mode !== 'forgot')
                    <x-field name="password" :label="$mode === 'reset' ? 'Nouveau mot de passe' : 'Mot de passe'" type="password" required :autocomplete="$mode === 'login' ? 'current-password' : 'new-password'" /><button
                        class="text-button reveal-password" type="button">Afficher le mot de passe</button>
                @endif
                @if (in_array($mode, ['register', 'reset']))
                    <p class="hint">Au moins 8 caractères, une lettre et un chiffre.</p><x-field
                        name="password_confirmation" label="Confirmation du mot de passe" type="password" required
                        autocomplete="new-password" />
                @endif
                @if ($mode === 'reset')
                    <input type="hidden" name="token" value="{{ $token }}">
                @endif
                @if ($mode === 'login')
                    <div class="row spread"><label class="checkbox"><input type="checkbox" name="remember" value="1">
                            Se souvenir de moi</label><a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                    </div>
                @endif
                <button
                    class="full">{{ ['login' => 'Se connecter', 'register' => 'Créer un compte', 'forgot' => 'Envoyer le lien de réinitialisation', 'reset' => 'Réinitialiser le mot de passe'][$mode] }}</button>
            </form>
            <p class="auth-link">
                @if ($mode === 'login')
                    Pas encore de compte ?
                <a href="{{ route('register') }}">Créer un compte</a>@else<a href="{{ route('login') }}">Retour à la
                        connexion</a>
                @endif
            </p>
        </div>
</section>@endsection

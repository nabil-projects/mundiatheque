@extends('layout')
@section('title', 'Bienvenue')
@section('content')
<section class="welcome">
    <div>
        <div class="eyebrow">Bibliothèque universitaire</div>
        <h1>Un livre.<br>De nouvelles <em>perspectives.</em></h1>
        <p>Explorez le catalogue de Mundiapolis, réservez une salle de travail et découvrez les activités du campus.</p>
        <div class="welcome-actions">
            <a class="button" href="{{ route('login') }}">Se connecter <span aria-hidden="true">→</span></a>
            <a class="button secondary" href="{{ route('register') }}">Créer un compte</a>
        </div>
    </div>
    <figure class="library-art">
        <img src="{{ asset('images/campus-nouaceur.jpg') }}" alt="Façade de l'université Mundiapolis sur le campus de Nouaceur" fetchpriority="high">
        <svg class="sunburst" viewBox="0 0 100 100" aria-hidden="true">
            @for ($i = 0; $i < 16; $i++)
                <path d="M50 3V35" transform="rotate({{ $i * 22.5 }} 50 50)" stroke="currentColor" stroke-width="5"/>
            @endfor
        </svg>
    </figure>
</section>
<section class="services" aria-label="Services de la bibliothèque">
    @foreach ([
        ['Catalogue', 'Recherchez un titre et vérifiez sa disponibilité.', 'M12 6Q7 3 2 5V20Q7 18 12 21Q17 18 22 20V5Q17 3 12 6V21'],
        ['Salles de travail', 'Choisissez un créneau pour votre groupe.', 'M3 21H21M5 21V3H19V21M9 21V6L17 4V21M14 13H13'],
        ['Vie du campus', 'Proposez une activité ou inscrivez-vous à un événement.', 'M3 5H21V21H3ZM3 10H21M8 3V7M16 3V7M9 15L11 17L16 13'],
    ] as [$title, $description, $icon])
        <article>
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
            <div><h2>{{ $title }}</h2><p>{{ $description }}</p></div>
        </article>
    @endforeach
</section>
@endsection

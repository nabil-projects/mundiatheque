@extends('layout') @section('title', 'Bienvenue') @section('content')<section class="welcome">
    <div>
        <h1>Un livre.<br>De nouvelles perspectives.</h1>
        <p>Bienvenue à la bibliothèque Mundiapolis. Retrouvez vos ouvrages, réservez un espace de travail et participez
            à la vie du campus.</p><a class="button" href="{{ route('login') }}">Get Started <span
                aria-hidden="true">→</span></a>
    </div><img src="{{ asset('images/library.png') }}" alt="Bibliothèque et espace de lecture">
</section>@endsection

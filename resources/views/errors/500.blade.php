@extends('layout') @section('title', 'Une erreur est survenue') @section('content')<section class="panel reading">
    <h1>Une erreur est survenue</h1>
    <p>Impossible de charger les informations. Veuillez réessayer.</p>
    <div class="row"><a class="button" href="{{ url()->current() }}">Réessayer</a><a href="{{ route('home') }}">Retour à
            l’accueil</a></div>
</section>@endsection

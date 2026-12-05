@extends('layout') @section('title', 'Session expirée') @section('content')<section class="panel reading">
    <h1>Session expirée</h1>
    <p>Actualisez la page et recommencez votre saisie.</p>
    <div class="row"><a class="button" href="{{ url()->current() }}">Réessayer</a><a href="{{ route('home') }}">Retour à
            l’accueil</a></div>
</section>@endsection

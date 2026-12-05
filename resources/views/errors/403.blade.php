@extends('layout') @section('title', 'Accès non autorisé') @section('content')<section class="panel reading">
    <h1>Accès non autorisé</h1>
    <p>Votre compte ne permet pas d’accéder à cette page.</p>
    <div class="row"><a class="button" href="{{ url()->current() }}">Réessayer</a><a href="{{ route('home') }}">Retour à
            l’accueil</a></div>
</section>@endsection

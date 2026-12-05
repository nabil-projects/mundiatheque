@extends('layout') @section('title', 'Page introuvable') @section('content')<section class="panel reading">
    <h1>Page introuvable</h1>
    <p>La ressource demandée n’est plus disponible.</p>
    <div class="row"><a class="button" href="{{ url()->current() }}">Réessayer</a><a href="{{ route('home') }}">Retour à
            l’accueil</a></div>
</section>@endsection

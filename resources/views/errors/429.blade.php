@extends('layout') @section('title', 'Trop de tentatives') @section('content')<section class="panel reading">
    <h1>Trop de tentatives</h1>
    <p>Veuillez patienter une minute avant de réessayer.</p>
    <div class="row"><a class="button" href="{{ url()->current() }}">Réessayer</a><a href="{{ route('home') }}">Retour à
            l’accueil</a></div>
</section>@endsection

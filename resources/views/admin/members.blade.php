@extends('layout') @section('title', 'Gestion des membres') @section('content')<div class="page-heading">
    <div>
        <h1>Gestion des membres</h1>
        <p>{{ $members->total() }} membre(s) de la bibliothèque</p>
    </div><a class="button" href="{{ route('admin.members.create') }}">Ajouter un membre</a>
</div>
<form class="filters"><input name="q" value="{{ request('q') }}" placeholder="Rechercher un membre…"
        aria-label="Rechercher un membre"><button>Rechercher</button></form>
<div class="panel table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>E-mail</th>
                <th>Emprunts actifs</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($members as $member)
                <tr>
                    <td>{{ $member->first_name }} {{ $member->name }}</td>
                    <td>{{ $member->email }}</td>
                    <td>{{ $member->loans_count }}</td>
                    <td>{{ $member->role === 'admin' ? 'Administrateur' : 'Lecteur' }}</td>
                    <td><span
                            class="status {{ $member->active ? 'status-confirmed' : 'status-rejected' }}">{{ $member->active ? 'Actif' : 'Inactif' }}</span>
                    </td>
                    <td><a href="{{ route('admin.members.edit', $member) }}">Modifier</a>
                        <form class="inline" method="post" action="{{ route('admin.members.destroy', $member) }}"
                            data-confirm="Supprimer ce membre ?">@csrf @method('DELETE')<button
                                class="text-button danger-text">Supprimer</button></form>
                    </td>
            </tr>@empty<tr>
                    <td colspan="6">Aucun membre trouvé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>{{ $members->links('pagination::simple-default') }}@endsection

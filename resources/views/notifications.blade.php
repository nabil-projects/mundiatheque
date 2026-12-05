@extends('layout') @section('title', 'Notifications') @section('content')<div class="page-heading">
    <h1>Notifications</h1>
    <form method="post" action="{{ route('notifications.read') }}">@csrf<button class="secondary">Tout marquer comme
            lu</button></form>
</div>
<div class="list">
    @forelse($notifications as $n)
        <article class="panel list-item">
            <p>{{ $n->data['message'] }}</p><small>{{ $n->created_at->format('d/m/Y H:i') }} ·
                {{ $n->read_at ? 'Lue' : 'Non lue' }}</small>
    </article>@empty<p>Aucune notification.</p>
    @endforelse
</div>{{ $notifications->links('pagination::simple-default') }}@endsection

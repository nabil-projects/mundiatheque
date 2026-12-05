@extends('layout') @section('title', 'Mes activités') @section('content')<h1>
    Mes activités</h1>
<h2>Mes inscriptions</h2>
<div class="list">
    @forelse($registrations as $r)
        <article class="panel list-item">
            <div>
                <h3><a href="{{ route('activities.show', $r->activity) }}">{{ $r->activity->title }}</a></h3>
                <p>{{ $r->activity->starts_at?->format('d/m/Y H:i') }} ·
                    {{ $r->activity->room?->name ?? $r->activity->location }}</p><x-status :value="$r->status" />
            </div>
            @if ($r->status !== 'cancelled' && $r->activity->starts_at?->isFuture())
                <form method="post" action="{{ route('activities.withdraw', $r) }}"
                    data-confirm="Annuler votre participation ?">@csrf @method('DELETE')<button class="secondary">Se
                        désister</button></form>
            @endif
        </article>
    @empty<p>Aucune inscription.</p>
    @endforelse
</div>
<h2>Mes propositions</h2>
@forelse($proposals as $p)
    <article class="panel list-item"><a href="{{ route('activities.show', $p) }}">{{ $p->title }}</a><x-status
        :value="$p->status" /></article>@empty<p>Aucune proposition.</p>
@endforelse @endsection

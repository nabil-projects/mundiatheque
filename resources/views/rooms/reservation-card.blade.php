<article class="panel list-item">
    <div>
        <h2>{{ $r->room->name }}</h2>
        <p>{{ $r->starts_at->format('d/m/Y') }} · {{ $r->starts_at->format('H:i') }} – {{ $r->ends_at->format('H:i') }}
        </p>
        <p>{{ $r->participants }} participant(s)@if ($admin)
                · Client #{{ $r->user_id }} : {{ $r->user->first_name }} {{ $r->user->name }}
            @endif
        </p>
        <x-status :value="$r->status" />
        @if ($r->reason)
            <p>Motif : {{ $r->reason }}</p>
            @endif @if ($r->activity)
                <p>Événement : <a href="{{ route('activities.show', $r->activity) }}">{{ $r->activity->title }}</a></p>
            @endif
    </div>
    <div>
        @if ($admin && $r->status === 'pending')
            <form method="post" action="{{ route('admin.rooms.decide', $r) }}">@csrf<input type="hidden" name="status"
                    value="confirmed"><button>Valider</button></form>
            <details>
                <summary>Refuser</summary>
                <form method="post" action="{{ route('admin.rooms.decide', $r) }}">@csrf<input type="hidden"
                        name="status" value="rejected"><x-field name="reason" :id="'reason-' . $r->id" label="Motif du refus"
                        required /><button class="danger">Confirmer le refus</button></form>
            </details>
            @endif @if (
                !$r->activity_id &&
                    $r->user_id === auth()->id() &&
                    in_array($r->status, ['pending', 'confirmed']) &&
                    $r->starts_at->isFuture())
                <form method="post" action="{{ route('rooms.cancel', $r) }}"
                    data-confirm="Annuler cette réservation ?">@csrf @method('DELETE')<button
                        class="secondary">Annuler</button></form>
            @endif
    </div>
</article>

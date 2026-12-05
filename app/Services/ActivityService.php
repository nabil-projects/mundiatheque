<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Registration;
use App\Models\Room;
use App\Models\RoomReservation;
use App\Models\User;
use App\Notifications\LibraryNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivityService
{
    public function vote(Activity $a, User $user): void
    {
        DB::transaction(function () use ($a, $user) {
            $a = Activity::lockForUpdate()->findOrFail($a->id);
            if ($a->kind !== 'proposal' || $a->status !== 'open' || ! $a->vote_deadline?->isFuture()) {
                throw ValidationException::withMessages(['operation' => 'Le vote est clôturé.']);
            }
            if ($a->votes()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['operation' => 'Vous avez déjà voté pour cette proposition.']);
            }
            $a->votes()->create(['user_id' => $user->id]);
        });
    }

    public function register(Activity $a, User $user): void
    {
        DB::transaction(function () use ($a, $user) {
            $a = Activity::lockForUpdate()->findOrFail($a->id);
            if ($a->kind !== 'event' || ! in_array($a->status, ['planned', 'full']) || ! $a->registration_open || ! $a->starts_at?->isFuture()) {
                throw ValidationException::withMessages(['operation' => 'Les inscriptions sont fermées.']);
            }
            $existing = $a->registrations()->where('user_id', $user->id)->first();
            if ($existing && $existing->status !== 'cancelled') {
                throw ValidationException::withMessages(['operation' => 'Vous êtes déjà inscrit ou en liste d’attente.']);
            }
            $this->promoteWaiting($a);
            $status = $a->places > 0 ? 'confirmed' : 'waiting';
            $a->registrations()->updateOrCreate(['user_id' => $user->id], ['status' => $status, 'queued_at' => now()]);
            $this->syncStatus($a);
        });
    }

    public function withdraw(Registration $r): void
    {
        DB::transaction(function () use ($r) {
            $a = Activity::lockForUpdate()->findOrFail($r->activity_id);
            $r = Registration::lockForUpdate()->findOrFail($r->id);
            if (! $a->starts_at?->isFuture() || $r->status === 'cancelled') {
                throw ValidationException::withMessages(['operation' => 'Désistement non autorisé.']);
            }
            $wasConfirmed = $r->status === 'confirmed';
            $r->update(['status' => 'cancelled']);
            if ($wasConfirmed) {
                $this->promoteWaiting($a);
            }
            $this->syncStatus($a);
        });
    }

    public function syncStatus(Activity $a): void
    {
        $a->update(['status' => $a->places === 0 ? 'full' : 'planned']);
    }

    private function promoteWaiting(Activity $activity): void
    {
        $waiting = $activity->registrations()
            ->where('status', 'waiting')
            ->whereRelation('user', 'active', true)
            ->orderBy('queued_at')
            ->orderBy('id');

        while ($activity->places > 0 && ($next = $waiting->first())) {
            $next->update(['status' => 'confirmed']);
            $next->user->notify(new LibraryNotice('Votre place à « '.$activity->title.' » est confirmée.'));
        }
    }

    public function saveEvent(array $data, User $user, ?Activity $a = null, bool $manual = false): Activity
    {
        return DB::transaction(function () use ($data, $user, $a, $manual) {
            if ($a) {
                $a = Activity::lockForUpdate()->findOrFail($a->id);
                if ($a->kind === 'proposal' && $a->votes()->count() < config('library.vote_threshold') && ! $manual) {
                    throw ValidationException::withMessages(['manual' => 'Seuil de votes non atteint : confirmez la validation manuelle.']);
                }
                if ($data['capacity'] < $a->registrations()->where('status', 'confirmed')->count()) {
                    throw ValidationException::withMessages(['capacity' => 'La capacité ne peut pas être inférieure au nombre d’inscrits.']);
                }
            }
            $old = $a ? RoomReservation::where('activity_id', $a->id)->first() : null;
            $room = ! empty($data['room_id']) ? Room::lockForUpdate()->findOrFail($data['room_id']) : null;
            if ($room) {
                app(RoomService::class)->check($room, ['starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'participants' => $data['capacity']], $old?->id);
            }
            $data['kind'] = 'event';
            $data['status'] = 'planned';
            $data['user_id'] = $a?->user_id ?? $user->id;
            if ($a) {
                $a->update($data);
            } else {
                $a = Activity::create($data);
            }
            if ($old) {
                $old->delete();
            }
            if ($room) {
                RoomReservation::create(['room_id' => $room->id, 'user_id' => $user->id, 'activity_id' => $a->id, 'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'participants' => $data['capacity'], 'status' => 'confirmed']);
            }
            $this->promoteWaiting($a);
            $this->syncStatus($a);

            return $a;
        });
    }

    public function delete(Activity $a): void
    {
        DB::transaction(function () use ($a) {
            $a = Activity::lockForUpdate()->findOrFail($a->id);
            foreach ($a->registrations()->whereIn('status', ['confirmed', 'waiting'])->with('user')->get() as $r) {
                $r->user->notify(new LibraryNotice('L’événement « '.$a->title.' » a été supprimé.'));
            }
            RoomReservation::where('activity_id', $a->id)->delete();
            $a->delete();
        });
    }
}

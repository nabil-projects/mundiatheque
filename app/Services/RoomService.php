<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomReservation;
use App\Models\User;
use App\Notifications\LibraryNotice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomService
{
    // Verifie la disponibilite, la capacite et le chevauchement d'un creneau.
    public function check(Room $room, array $data, ?int $ignore = null): void
    {
        if ($room->status !== 'active') {
            throw ValidationException::withMessages(['room_id' => 'Salle en maintenance.']);
        }
        if ($data['participants'] > $room->capacity) {
            throw ValidationException::withMessages(['participants' => 'Capacité de la salle dépassée.']);
        }
        if (Carbon::parse($data['starts_at'])->isPast() || Carbon::parse($data['ends_at'])->lte(Carbon::parse($data['starts_at']))) {
            throw ValidationException::withMessages(['starts_at' => 'Le créneau doit être futur et son début doit précéder sa fin.']);
        }
        if ($room->reservations()->where('status', 'confirmed')->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists()) {
            throw ValidationException::withMessages(['starts_at' => 'Créneau déjà réservé. Veuillez choisir un autre horaire.']);
        }
    }

    // Cree une demande de reservation dans une transaction verrouillee.
    public function request(Room $room, User $user, array $data): RoomReservation
    {
        return DB::transaction(function () use ($room, $user, $data) {
            $room = Room::lockForUpdate()->findOrFail($room->id);
            $this->check($room, $data);

            return $room->reservations()->create($data + ['user_id' => $user->id, 'status' => 'pending']);
        });
    }

    // Confirme ou refuse une demande et notifie son proprietaire.
    public function decide(RoomReservation $reservation, string $status, ?string $reason): void
    {
        DB::transaction(function () use ($reservation, $status, $reason) {
            $room = Room::lockForUpdate()->findOrFail($reservation->room_id);
            $reservation = RoomReservation::lockForUpdate()->findOrFail($reservation->id);
            if ($reservation->status !== 'pending' || $reservation->activity_id) {
                throw ValidationException::withMessages(['operation' => 'Demande déjà traitée.']);
            }
            if ($status === 'confirmed') {
                $this->check($room, ['starts_at' => $reservation->starts_at->toDateTimeString(), 'ends_at' => $reservation->ends_at->toDateTimeString(), 'participants' => $reservation->participants], $reservation->id);
            }
            if ($status === 'rejected' && ! trim($reason ?? '')) {
                throw ValidationException::withMessages(['reason' => 'Le motif est obligatoire.']);
            }
            $reservation->update(['status' => $status, 'reason' => $reason]);
            $reservation->user->notify(new LibraryNotice('Réservation de '.$room->name.' : '.($status === 'confirmed' ? 'Confirmée' : 'Refusée. '.$reason)));
        });
    }
}

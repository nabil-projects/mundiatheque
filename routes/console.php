<?php

use App\Models\Activity;
use App\Services\CirculationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Expire les reservations et ferme les propositions dont le vote est termine.
Artisan::command('library:expire', function () {
    app(CirculationService::class)->expireAll();
    Activity::where('kind', 'proposal')->where('status', 'open')->where('vote_deadline', '<=', now())->update(['status' => 'closed']);
    $this->info('Réservations expirées et votes clôturés.');
});
// Execute automatiquement le traitement chaque minute sans chevauchement.
Schedule::command('library:expire')->everyMinute()->withoutOverlapping();

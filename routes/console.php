<?php

use App\Models\Activity;
use App\Services\CirculationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('library:expire', function () {
    app(CirculationService::class)->expireAll();
    Activity::where('kind', 'proposal')->where('status', 'open')->where('vote_deadline', '<=', now())->update(['status' => 'closed']);
    $this->info('Réservations expirées et votes clôturés.');
});
Schedule::command('library:expire')->everyMinute()->withoutOverlapping();

<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree les inscriptions aux activites.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $t->string('status');
            $t->dateTime('queued_at');
            $t->timestamps();
            $t->unique(['user_id', 'activity_id']);
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('registrations');
    }
};

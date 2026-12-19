<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree les reservations de salles et leurs horaires.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('room_reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->foreignId('activity_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->unsignedInteger('participants');
            $t->string('status')->default('pending');
            $t->text('reason')->nullable();
            $t->timestamps();
            $t->index(['room_id', 'status', 'starts_at']);
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('room_reservations');
    }
};

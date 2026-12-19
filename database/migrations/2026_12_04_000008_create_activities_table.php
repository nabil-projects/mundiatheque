<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree les propositions et evenements de la bibliotheque.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('title');
            $t->text('description');
            $t->string('kind')->default('proposal');
            $t->string('status')->default('pending');
            $t->timestamp('vote_deadline')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->string('location')->nullable();
            $t->unsignedInteger('capacity')->nullable();
            $t->boolean('registration_open')->default(true);
            $t->timestamps();
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('activities');
    }
};

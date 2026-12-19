<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree les votes associes aux propositions.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'activity_id']);
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('votes');
    }
};

<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree les salles disponibles dans la bibliotheque.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedInteger('capacity');
            $t->text('equipment')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('rooms');
    }
};

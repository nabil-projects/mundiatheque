<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree les categories du catalogue.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('categories');
    }
};

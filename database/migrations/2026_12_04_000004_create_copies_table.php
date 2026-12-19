<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree les exemplaires physiques rattaches aux livres.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('copies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained()->cascadeOnDelete();
            $t->string('code')->unique();
            $t->string('condition')->default('Bon');
            $t->string('status')->default('available');
            $t->timestamps();
            $t->index(['book_id', 'status']);
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('copies');
    }
};

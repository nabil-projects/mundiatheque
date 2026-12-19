<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree l'historique des emprunts.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('loans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('copy_id')->constrained()->restrictOnDelete();
            $t->dateTime('borrowed_at');
            $t->dateTime('due_at');
            $t->timestamp('returned_at')->nullable();
            $t->unsignedTinyInteger('renewals')->default(0);
            $t->timestamps();
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('loans');
    }
};

<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree la file des reservations de livres.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('book_reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('book_id')->constrained()->restrictOnDelete();
            $t->foreignId('copy_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status')->default('waiting');
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['book_id', 'status', 'id']);
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('book_reservations');
    }
};

<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Cree la table principale des livres.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::create('books', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->string('author');
            $t->string('isbn', 20)->nullable()->unique();
            $t->unsignedSmallInteger('year')->nullable();
            $t->text('description')->nullable();
            $t->string('publisher')->nullable();
            $t->unsignedInteger('pages')->nullable();
            $t->string('cover')->nullable();
            $t->boolean('archived')->default(false);
            $t->timestamps();
            $t->index(['archived', 'title']);
        });
    }

    protected function revert(): void
    {
        Schema::dropIfExists('books');
    }
};

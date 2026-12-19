<?php

use Database\Migrations\LibraryMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/support/LibraryMigration.php';

// Ajoute les champs propres aux membres de la bibliotheque.
return new class extends LibraryMigration
{
    protected function apply(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('first_name')->default('');
            $t->string('role')->default('lecteur');
            $t->boolean('active')->default(true);
        });
    }

    protected function revert(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['first_name', 'role', 'active']));
    }
};

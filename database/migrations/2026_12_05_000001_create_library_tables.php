<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Migration de compatibilite pour les anciennes installations de la bibliotheque.
return new class extends Migration
{
    public function up(): void
    {
        // Compatibility marker for databases migrated before the split.
    }

    public function down(): void
    {
        // The original batch also created the library tables before they were split.
        if (! in_array('2026_12_04_000001_add_library_fields_to_users_table', app('migration.repository')->getRan(), true)) {
            foreach (['notifications', 'registrations', 'votes', 'room_reservations', 'activities', 'rooms', 'book_reservations', 'loans', 'copies', 'books', 'categories'] as $table) {
                Schema::dropIfExists($table);
            }
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['first_name', 'role', 'active']));
        }
    }
};

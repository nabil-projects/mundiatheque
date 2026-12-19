<?php

namespace Database\Migrations;

use Illuminate\Database\Migrations\Migration;

abstract class LibraryMigration extends Migration
{
    // The legacy migration runs last on fresh installs and rolls back first.
    // If it is still recorded, it owns the schema on an upgraded installation.
    private function legacyMigrationRecorded(): bool
    {
        return in_array('2026_12_05_000001_create_library_tables', app('migration.repository')->getRan(), true);
    }

    final public function up(): void
    {
        if (! $this->legacyMigrationRecorded()) {
            $this->apply();
        }
    }

    final public function down(): void
    {
        if (! $this->legacyMigrationRecorded()) {
            $this->revert();
        }
    }

    abstract protected function apply(): void;

    abstract protected function revert(): void;
}

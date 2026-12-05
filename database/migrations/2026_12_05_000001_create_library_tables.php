<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('first_name')->default('');
            $t->string('role')->default('lecteur');
            $t->boolean('active')->default(true);
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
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
        Schema::create('copies', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained()->cascadeOnDelete();
            $t->string('code')->unique();
            $t->string('condition')->default('Bon');
            $t->string('status')->default('available');
            $t->timestamps();
            $t->index(['book_id', 'status']);
        });
        Schema::create('loans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('copy_id')->constrained()->restrictOnDelete();
            $t->timestamp('borrowed_at');
            $t->timestamp('due_at');
            $t->timestamp('returned_at')->nullable();
            $t->unsignedTinyInteger('renewals')->default(0);
            $t->timestamps();
        });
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
        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedInteger('capacity');
            $t->text('equipment')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });
        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('title');
            $t->text('description');
            $t->string('kind')->default('proposal');
            $t->string('status')->default('pending');
            $t->timestamp('vote_deadline')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->string('location')->nullable();
            $t->unsignedInteger('capacity')->nullable();
            $t->boolean('registration_open')->default(true);
            $t->timestamps();
        });
        Schema::create('room_reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->foreignId('activity_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->unsignedInteger('participants');
            $t->string('status')->default('pending');
            $t->text('reason')->nullable();
            $t->timestamps();
            $t->index(['room_id', 'status', 'starts_at']);
        });
        Schema::create('votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'activity_id']);
        });
        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $t->string('status');
            $t->timestamp('queued_at');
            $t->timestamps();
            $t->unique(['user_id', 'activity_id']);
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'registrations', 'votes', 'room_reservations', 'activities', 'rooms', 'book_reservations', 'loans', 'copies', 'books', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['first_name', 'role', 'active']));
    }
};

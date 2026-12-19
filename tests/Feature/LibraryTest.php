<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Room;
use App\Models\RoomReservation;
use App\Models\User;
use App\Notifications\LibraryNotice;
use App\Services\ActivityService;
use App\Services\CirculationService;
use App\Services\RoomService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    // Couvre les parcours publics, lecteurs, administrateurs et les regles metier.
    use RefreshDatabase;

    private User $reader;

    private User $admin;

    private Book $book;

    private Room $room;

    protected function setUp(): void
    {
        // Prepare les donnees communes a chaque test.
        parent::setUp();
        $this->reader = User::factory()->create(['first_name' => 'Nabil']);
        $this->admin = User::factory()->create(['first_name' => 'Admin', 'role' => 'admin']);
        $category = Category::create(['name' => 'Roman']);
        $this->book = Book::create(['title' => 'Le Petit Prince', 'author' => 'Antoine de Saint-Exupéry', 'category_id' => $category->id, 'year' => 1943]);
        $this->book->copies()->create(['code' => 'TEST-001']);
        $this->room = Room::create(['name' => 'Lecture A', 'capacity' => 10]);
    }

    private function event(array $extra = []): Activity
    {
        // Fabrique rapidement un evenement valide pour les tests d'activites.
        return Activity::create(array_replace(['title' => 'Club de lecture', 'description' => 'Lecture collective', 'kind' => 'event', 'status' => 'planned', 'user_id' => $this->admin->id, 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHour(), 'location' => 'Campus', 'capacity' => 1], $extra));
    }

    private function slot(array $extra = []): array
    {
        // Retourne un creneau horaire futur par defaut.
        return array_replace(['starts_at' => now()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s'), 'ends_at' => now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s'), 'participants' => 2], $extra);
    }

    private function bookData(array $extra = []): array
    {
        // Retourne les donnees minimales d'un livre valide.
        return array_replace(['title' => 'Nouveau livre', 'author' => 'Auteur', 'category_id' => $this->book->category_id, 'year' => 2020, 'quantity' => 2, 'isbn' => '9782070408504'], $extra);
    }

    private function eventData(array $extra = []): array
    {
        return array_replace(['title' => 'Événement', 'description' => 'Description', 'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'), 'ends_at' => now()->addDays(3)->addHour()->format('Y-m-d H:i:s'), 'room_id' => $this->room->id, 'capacity' => 5, 'registration_open' => 1], $extra);
    }

    public static function publicPages(): array
    {
        return array_map(fn ($u) => [$u], ['/', '/connexion', '/inscription', '/mot-de-passe-oublie']);
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_render(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public static function readerPages(): array
    {
        return array_map(fn ($u) => [$u], ['/catalogue', '/livres/1', '/mes-emprunts', '/mes-reservations', '/salles', '/mes-salles', '/activites', '/mes-activites', '/profil', '/notifications']);
    }

    #[DataProvider('readerPages')]
    public function test_reader_pages_render_and_require_authentication(string $url): void
    {
        $this->get($url)->assertRedirect('/connexion');
        $this->actingAs($this->reader)->get($url)->assertOk();
    }

    public static function adminPages(): array
    {
        return array_map(fn ($u) => [$u], ['/administration', '/administration/books', '/administration/books/create', '/administration/books/1/edit', '/administration/emprunts', '/administration/rooms/create', '/administration/rooms/1/edit', '/administration/reservations-salles', '/administration/activities/create', '/administration/membres', '/administration/membres/ajouter', '/administration/membres/1/modifier']);
    }

    #[DataProvider('adminPages')]
    public function test_admin_pages_are_restricted_and_render(string $url): void
    {
        $this->get($url)->assertRedirect('/connexion');
        $this->actingAs($this->reader)->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }

    public function test_registration_forces_reader_role_and_hashes_password(): void
    {
        $this->post('/inscription', ['name' => 'Test', 'first_name' => 'Étudiant', 'email' => 'new@example.test', 'password' => 'Password2026', 'password_confirmation' => 'Password2026', 'role' => 'admin', 'active' => false])->assertRedirect('/connexion');
        $u = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('lecteur', $u->role);
        $this->assertTrue($u->active);
        $this->assertTrue(Hash::check('Password2026', $u->password));
        $this->assertGuest();
    }

    public function test_registration_validates_required_fields_unique_email_and_password(): void
    {
        $this->post('/inscription', [])->assertSessionHasErrors(['name', 'first_name', 'email', 'password']);
        $this->post('/inscription', ['name' => 'A', 'first_name' => 'B', 'email' => $this->reader->email, 'password' => 'abcdefgh', 'password_confirmation' => 'abc'])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_roles_remember_and_logout(): void
    {
        $this->reader->update(['password' => 'Password2026']);
        $this->post('/connexion', ['email' => $this->reader->email, 'password' => 'bad'])->assertSessionHasErrors('email');
        $this->post('/connexion', ['email' => $this->reader->email, 'password' => 'Password2026', 'remember' => 1])->assertRedirect('/catalogue');
        $this->assertAuthenticatedAs($this->reader);
        $this->assertNotNull($this->reader->fresh()->remember_token);
        $this->get('/')->assertRedirect('/catalogue');
        $this->post('/deconnexion')->assertRedirect('/');
        $this->assertGuest();
        $this->admin->update(['password' => 'Password2026']);
        $this->post('/connexion', ['email' => $this->admin->email, 'password' => 'Password2026'])->assertRedirect('/administration');
    }

    public function test_inactive_users_cannot_login_or_keep_access(): void
    {
        $this->reader->forceFill(['password' => 'Password2026', 'active' => false])->save();
        $this->post('/connexion', ['email' => $this->reader->email, 'password' => 'Password2026'])->assertSessionHasErrors('email');
        $this->actingAs($this->reader)->get('/catalogue')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_login_rate_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/connexion', ['email' => 'limit@example.test', 'password' => 'bad'])->assertStatus(302);
        }$this->post('/connexion', ['email' => 'limit@example.test', 'password' => 'bad'])->assertStatus(429);
    }

    public function test_password_reset_neutral_response_and_notification(): void
    {
        Notification::fake();
        $this->post('/mot-de-passe-oublie', ['email' => $this->reader->email])->assertSessionHas('success');
        $message = session('success');
        Notification::assertSentTo($this->reader, ResetPassword::class);
        $this->post('/mot-de-passe-oublie', ['email' => 'missing@example.test'])->assertSessionHas('success', $message);
    }

    public function test_reset_tokens_expire_replace_and_are_single_use_and_remove_sessions(): void
    {
        $first = Password::createToken($this->reader);
        $second = Password::createToken($this->reader);
        $this->assertFalse(Password::tokenExists($this->reader, $first));
        $this->assertTrue(Password::tokenExists($this->reader, $second));
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $this->reader->id, 'payload' => '', 'last_activity' => time()]);
        $this->get('/reinitialiser/'.$second.'?email='.urlencode($this->reader->email))->assertOk();
        $data = ['email' => $this->reader->email, 'token' => $second, 'password' => 'NewPassword2026', 'password_confirmation' => 'NewPassword2026'];
        $this->post('/reinitialiser', $data)->assertRedirect('/connexion');
        $this->assertTrue(Hash::check('NewPassword2026', $this->reader->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->post('/reinitialiser', $data)->assertSessionHasErrors('email');
        $token = Password::createToken($this->reader);
        $this->travel(31)->minutes();
        $this->get('/reinitialiser/'.$token.'?email='.urlencode($this->reader->email))->assertRedirect('/mot-de-passe-oublie');
        $this->post('/reinitialiser', array_replace($data, ['token' => $token]))->assertSessionHasErrors('email');
    }

    public function test_catalogue_search_filters_archives_and_empty_states(): void
    {
        $this->actingAs($this->reader)->get('/catalogue?q=Petit')->assertSee('Le Petit Prince');
        $this->get('/catalogue?q=inexistant')->assertSee('Aucun livre ne correspond');
        $this->get('/catalogue?availability=available')->assertSee('Le Petit Prince');
        $this->get('/catalogue?availability=unavailable')->assertDontSee('Le Petit Prince');
        $this->book->update(['archived' => true]);
        $this->get('/catalogue')->assertDontSee('Le Petit Prince');
        $this->get('/livres/'.$this->book->id)->assertNotFound();
        $this->actingAs($this->admin)->get('/livres/'.$this->book->id)->assertOk();
    }

    public function test_pagination_keeps_filters(): void
    {
        for ($i = 0; $i < 15; $i++) {
            Book::create(['title' => 'Roman '.$i, 'author' => 'Auteur', 'category_id' => $this->book->category_id]);
        }

        $this->actingAs($this->reader)->get('/catalogue?q=Roman&sort=author')
            ->assertSee('q=Roman&sort=author&page=2')
            ->assertSee('aria-current="page">1</span>', false)
            ->assertSee('Livres 1 à 12 sur 15')
            ->assertDontSee('Roman 12');
        $this->get('/catalogue?q=Roman&sort=author&page=2')
            ->assertSee('aria-current="page">2</span>', false)
            ->assertSee('Livres 13 à 15 sur 15')
            ->assertSee('Roman 12')
            ->assertDontSee('Roman 11');
    }

    public function test_book_crud_quantity_cover_and_archive(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin)->post('/administration/books', $this->bookData(['cover' => UploadedFile::fake()->image('cover.png')]))->assertSessionHasNoErrors();
        $b = Book::where('title', 'Nouveau livre')->firstOrFail();
        $this->assertSame(2, $b->copies()->count());
        Storage::disk('public')->assertExists($b->cover);
        $this->put('/administration/books/'.$b->id, $this->bookData(['title' => 'Modifié', 'quantity' => 3]))->assertSessionHasNoErrors();
        $this->assertSame(3, $b->copies()->count());
        $this->put('/administration/books/'.$b->id, $this->bookData(['quantity' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(1, $b->copies()->count());
        $this->post('/administration/books/'.$b->id.'/archiver')->assertSessionHasNoErrors();
        $this->assertTrue((bool) $b->fresh()->archived);
        $this->delete('/administration/books/'.$b->id)->assertSessionHasNoErrors();
        $this->assertModelMissing($b);
    }

    public function test_invalid_isbn_year_and_quantities_are_rejected(): void
    {
        $this->actingAs($this->admin)->post('/administration/books', $this->bookData(['isbn' => '9780000000000', 'year' => now()->year + 1, 'quantity' => -1]))->assertSessionHasErrors(['isbn', 'year', 'quantity']);
        $this->post('/administration/books', $this->bookData())->assertSessionHasNoErrors();
        $this->post('/administration/books', $this->bookData())->assertSessionHasErrors('isbn');
    }

    public function test_book_history_prevents_delete_and_stock_reduction(): void
    {
        $loan = app(CirculationService::class)->borrow($this->book, $this->reader);
        $this->actingAs($this->admin)->put('/administration/books/'.$this->book->id, $this->bookData(['quantity' => 0]))->assertSessionHasErrors('quantity');
        $this->delete('/administration/books/'.$this->book->id)->assertSessionHasErrors('operation');
        app(CirculationService::class)->returnLoan($loan);
        $this->delete('/administration/books/'.$this->book->id)->assertSessionHasErrors('operation');
    }

    public function test_readers_cannot_mutate_admin_resources(): void
    {
        $this->actingAs($this->reader);
        foreach (['/administration/books', '/administration/rooms', '/administration/activities', '/administration/membres'] as $url) {
            $this->post($url, [])->assertForbidden();
        }$this->delete('/administration/books/'.$this->book->id)->assertForbidden();
        $this->post('/administration/books/'.$this->book->id.'/archiver')->assertForbidden();
    }

    public function test_borrow_renew_return_and_duplicate_return(): void
    {
        $this->actingAs($this->reader)->post('/livres/'.$this->book->id.'/emprunter')->assertRedirect('/mes-emprunts');
        $loan = Loan::firstOrFail();
        $original = $loan->due_at->copy();
        $this->assertSame(0, $this->book->available);
        $this->post('/emprunts/'.$loan->id.'/prolonger')->assertSessionHasNoErrors();
        $this->assertTrue($loan->fresh()->due_at->gt($original));
        $this->post('/emprunts/'.$loan->id.'/prolonger')->assertSessionHasErrors('operation');
        $this->post('/administration/emprunts/'.$loan->id.'/retour')->assertForbidden();
        $this->actingAs($this->admin)->post('/administration/emprunts/'.$loan->id.'/retour')->assertSessionHasNoErrors();
        $this->assertSame(1, $this->book->available);
        $this->post('/administration/emprunts/'.$loan->id.'/retour')->assertSessionHasErrors('operation');
    }

    public function test_cannot_borrow_unavailable_or_archived_book(): void
    {
        $this->actingAs($this->reader)->post('/livres/'.$this->book->id.'/emprunter')->assertSessionHasNoErrors();
        $this->post('/livres/'.$this->book->id.'/emprunter')->assertSessionHasErrors('operation');
        $this->book->update(['archived' => true]);
        $this->post('/livres/'.$this->book->id.'/emprunter')->assertSessionHasErrors('operation');
    }

    public function test_reservation_fifo_pickup_expiration_and_cancellation(): void
    {
        $s = app(CirculationService::class);
        $loan = $s->borrow($this->book, $this->admin);
        $a = $s->reserve($this->book, $this->reader);
        $other = User::factory()->create();
        $b = $s->reserve($this->book, $other);
        $this->assertSame(2, $b->position);
        $s->returnLoan($loan);
        $this->assertSame('ready', $a->fresh()->status);
        $this->assertSame(1, $b->position);
        $this->assertSame(0, $this->book->available);
        $this->assertSame(1, $this->reader->notifications()->count());
        $this->travel(49)->hours();
        $this->artisan('library:expire')->assertSuccessful();
        $this->assertSame('expired', $a->fresh()->status);
        $this->assertSame('ready', $b->fresh()->status);
        $s->cancel($b->fresh());
        $this->assertSame(1, $this->book->available);
    }

    public function test_ready_reservation_cannot_be_stolen_and_can_be_collected(): void
    {
        $s = app(CirculationService::class);
        $loan = $s->borrow($this->book, $this->admin);
        $r = $s->reserve($this->book, $this->reader);
        $s->returnLoan($loan);
        $this->actingAs($this->admin)->post('/livres/'.$this->book->id.'/emprunter')->assertSessionHasErrors('operation');
        $this->actingAs($this->reader)->post('/livres/'.$this->book->id.'/emprunter')->assertSessionHasNoErrors();
        $this->assertSame('collected', $r->fresh()->status);
    }

    public function test_reservation_rejects_duplicates_and_available_books(): void
    {
        $this->actingAs($this->reader)->post('/livres/'.$this->book->id.'/reserver')->assertSessionHasErrors('operation');
        app(CirculationService::class)->borrow($this->book, $this->admin);
        $this->post('/livres/'.$this->book->id.'/reserver')->assertSessionHasNoErrors();
        $this->post('/livres/'.$this->book->id.'/reserver')->assertSessionHasErrors('operation');
        $this->assertDatabaseCount('book_reservations', 1);
    }

    public function test_renewal_blocked_for_overdue_and_reserved_books_and_other_users(): void
    {
        $s = app(CirculationService::class);
        $l = $s->borrow($this->book, $this->reader);
        $this->actingAs(User::factory()->create())->post('/emprunts/'.$l->id.'/prolonger')->assertForbidden();
        $s->reserve($this->book, $this->admin);
        $this->actingAs($this->reader)->post('/emprunts/'.$l->id.'/prolonger')->assertSessionHasErrors('operation');
        $l->update(['due_at' => now()->subDay()]);
        $this->post('/emprunts/'.$l->id.'/prolonger')->assertSessionHasErrors('operation');
        $this->get('/mes-emprunts?status=overdue')->assertSee('En retard');
    }

    public function test_private_loans_reservations_and_activities_do_not_leak(): void
    {
        $s = app(CirculationService::class);
        $l = $s->borrow($this->book, $this->admin);
        $r = $s->reserve($this->book, $this->reader);
        $this->actingAs($this->reader)->get('/mes-emprunts')->assertDontSee($this->book->title);
        $this->actingAs($this->admin)->delete('/reservations/'.$r->id)->assertForbidden();
    }

    public function test_room_crud_and_unique_names(): void
    {
        $this->actingAs($this->admin)->post('/administration/rooms', ['name' => 'Nouvelle', 'capacity' => 5, 'status' => 'active'])->assertSessionHasNoErrors();
        $r = Room::where('name', 'Nouvelle')->firstOrFail();
        $this->post('/administration/rooms', ['name' => 'Nouvelle', 'capacity' => 0, 'status' => 'bad'])->assertSessionHasErrors(['name', 'capacity', 'status']);
        $this->put('/administration/rooms/'.$r->id, ['name' => 'Modifiée', 'capacity' => 6, 'status' => 'maintenance'])->assertSessionHasNoErrors();
        $this->assertSame('maintenance', $r->fresh()->status);
        $this->delete('/administration/rooms/'.$r->id)->assertSessionHasNoErrors();
        $this->assertModelMissing($r);
    }

    public function test_room_booking_uses_24_hour_times_and_pending_slots_are_private(): void
    {
        $day = now()->addDay()->toDateString();
        $url = '/salles?date='.$day;
        $form = [
            'start_date' => $day, 'start_time' => '22:00',
            'end_date' => $day, 'end_time' => '12:00',
            'participants' => 3, 'requested_room' => $this->room->id,
        ];
        $action = '/salles/'.$this->room->id.'/reserver';
        $this->actingAs($this->reader)->get($url)->assertSee('Heure (24 h)')->assertDontSee('datetime-local');
        $this->post($action, $form)->assertSessionHasErrors('ends_at');
        $form['end_date'] = now()->addDays(2)->toDateString();
        $form['end_time'] = '00:00';
        $this->post($action, $form)->assertRedirect('/mes-salles');
        $this->get($url)->assertSee('Votre demande du')->assertSee('22:00')->assertSee('En attente');
        $this->actingAs($this->admin)->get($url)->assertDontSee('Votre demande du')->assertDontSee('22:00');
        $this->post('/administration/reservations-salles/'.RoomReservation::sole()->id.'/decision', ['status' => 'confirmed'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->reader)->get($url)->assertSee('Votre réservation')->assertSee('Confirmée');
    }

    public function test_room_request_pending_then_validation_and_notification(): void
    {
        $this->actingAs($this->reader)->post('/salles/'.$this->room->id.'/reserver', $this->slot())->assertRedirect('/mes-salles');
        $r = RoomReservation::firstOrFail();
        $this->assertSame('pending', $r->status);
        $this->actingAs($this->admin)->post('/administration/reservations-salles/'.$r->id.'/decision', ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $r->fresh()->status);
        $this->assertSame(1, $this->reader->notifications()->count());
        $this->get('/administration/reservations-salles?view=week')->assertOk();
    }

    public function test_pending_overlaps_allowed_but_only_one_can_be_confirmed(): void
    {
        $s = app(RoomService::class);
        $a = $s->request($this->room, $this->reader, $this->slot());
        $b = $s->request($this->room, $this->admin, $this->slot());
        $s->decide($a, 'confirmed', null);
        $this->actingAs($this->admin)->post('/administration/reservations-salles/'.$b->id.'/decision', ['status' => 'confirmed'])->assertSessionHasErrors('starts_at');
        $this->assertSame('pending', $b->fresh()->status);
        $this->actingAs($this->reader)->post('/salles/'.$this->room->id.'/reserver', $this->slot())->assertSessionHasErrors('starts_at');
    }

    public function test_adjacent_room_slots_are_allowed(): void
    {
        $s = app(RoomService::class);
        $a = $s->request($this->room, $this->reader, $this->slot());
        $s->decide($a, 'confirmed', null);
        $b = $s->request($this->room, $this->reader, $this->slot(['starts_at' => now()->addDay()->setTime(11, 0)->format('Y-m-d H:i:s'), 'ends_at' => now()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s')]));
        $this->assertSame('pending', $b->status);
    }

    public function test_room_rejection_reason_and_client_cancellation(): void
    {
        $r = app(RoomService::class)->request($this->room, $this->reader, $this->slot());
        $url = '/administration/reservations-salles/'.$r->id.'/decision';
        $this->actingAs($this->admin)->post($url, ['status' => 'rejected'])->assertSessionHasErrors('reason');
        $this->post($url, ['status' => 'rejected', 'reason' => 'Fermeture exceptionnelle'])->assertSessionHasNoErrors();
        $this->actingAs($this->reader)->get('/mes-salles')->assertSee('Fermeture exceptionnelle');
        $new = app(RoomService::class)->request($this->room, $this->reader, $this->slot());
        $this->delete('/reservations-salles/'.$new->id)->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $new->fresh()->status);
    }

    public function test_room_capacity_dates_maintenance_revalidated_at_confirmation(): void
    {
        $this->actingAs($this->reader)->post('/salles/'.$this->room->id.'/reserver', $this->slot(['participants' => 11]))->assertSessionHasErrors('participants');
        $this->post('/salles/'.$this->room->id.'/reserver', $this->slot(['starts_at' => now()->subDay()]))->assertSessionHasErrors('starts_at');
        $this->post('/salles/'.$this->room->id.'/reserver', $this->slot(['ends_at' => now()->addDay()->setTime(9, 0)]))->assertSessionHasErrors('ends_at');
        $r = app(RoomService::class)->request($this->room, $this->reader, $this->slot());
        $this->room->update(['status' => 'maintenance']);
        $this->post('/salles/'.$this->room->id.'/reserver', $this->slot())->assertSessionHasErrors('room_id');
        $this->actingAs($this->admin)->post('/administration/reservations-salles/'.$r->id.'/decision', ['status' => 'confirmed'])->assertSessionHasErrors('room_id');
    }

    public function test_room_deletion_and_capacity_reduction_protect_reservations(): void
    {
        $r = app(RoomService::class)->request($this->room, $this->reader, $this->slot());
        app(RoomService::class)->decide($r, 'confirmed', null);
        $this->actingAs($this->admin)->delete('/administration/rooms/'.$this->room->id)->assertSessionHasErrors('operation');
        $this->put('/administration/rooms/'.$this->room->id, ['name' => $this->room->name, 'capacity' => 1, 'status' => 'active'])->assertSessionHasErrors('capacity');
    }

    public function test_room_cancellation_authorization(): void
    {
        $r = app(RoomService::class)->request($this->room, $this->reader, $this->slot());
        $this->actingAs($this->admin)->delete('/reservations-salles/'.$r->id)->assertForbidden();
        $this->actingAs($this->reader)->post('/administration/reservations-salles/'.$r->id.'/decision', ['status' => 'confirmed'])->assertForbidden();
    }

    public function test_proposal_moderation_vote_duplicate_and_deadline(): void
    {
        $this->actingAs($this->reader)->post('/propositions', ['title' => 'Atelier', 'description' => 'Écriture créative'])->assertSessionHasNoErrors();
        $a = Activity::firstOrFail();
        $this->assertSame('pending', $a->status);
        $this->post('/activites/'.$a->id.'/voter')->assertSessionHasErrors('operation');
        $this->actingAs($this->admin)->post('/administration/activities/'.$a->id.'/moderer', ['status' => 'open', 'vote_deadline' => now()->addDay()->format('Y-m-d H:i:s')])->assertSessionHasNoErrors();
        $this->actingAs($this->reader)->post('/activites/'.$a->id.'/voter')->assertSessionHasNoErrors();
        $this->post('/activites/'.$a->id.'/voter')->assertSessionHasErrors('operation');
        $this->assertSame(1, $a->votes()->count());
        $this->travel(2)->days();
        $this->post('/activites/'.$a->id.'/voter')->assertSessionHasErrors('operation');
        $this->artisan('library:expire')->assertSuccessful();
        $this->assertSame('closed', $a->fresh()->status);
    }

    public function test_proposal_required_fields_and_rejection(): void
    {
        $this->actingAs($this->reader)->post('/propositions', [])->assertSessionHasErrors(['title', 'description']);
        $a = $this->event(['kind' => 'proposal', 'status' => 'open', 'vote_deadline' => now()->addDay()]);
        $this->actingAs($this->admin)->post('/administration/activities/'.$a->id.'/moderer', ['status' => 'rejected'])->assertSessionHasNoErrors();
        $this->actingAs($this->reader)->post('/activites/'.$a->id.'/voter')->assertSessionHasErrors('operation');
        $this->get('/activites/'.$a->id)->assertNotFound();
    }

    public function test_conversion_requires_threshold_or_manual_confirmation(): void
    {
        $a = $this->event(['kind' => 'proposal', 'status' => 'open']);
        $url = '/administration/activities/'.$a->id;
        $this->actingAs($this->admin)->put($url, $this->eventData())->assertSessionHasErrors('manual');
        $this->assertSame('proposal', $a->fresh()->kind);
        $this->put($url, $this->eventData(['manual' => 1]))->assertSessionHasNoErrors();
        $this->assertSame('event', $a->fresh()->kind);
        $this->assertDatabaseHas('room_reservations', ['activity_id' => $a->id, 'status' => 'confirmed']);
    }

    public function test_conversion_when_vote_threshold_reached(): void
    {
        $a = $this->event(['kind' => 'proposal', 'status' => 'open', 'vote_deadline' => now()->addDay()]);
        config(['library.vote_threshold' => 1]);
        app(ActivityService::class)->vote($a, $this->reader);
        $this->actingAs($this->admin)->put('/administration/activities/'.$a->id, $this->eventData())->assertSessionHasNoErrors();
        $this->assertSame('event', $a->fresh()->kind);
    }

    public function test_event_crud_blocks_room_conflicts_and_releases_room_on_delete(): void
    {
        $this->actingAs($this->admin)->post('/administration/activities', $this->eventData())->assertSessionHasNoErrors();
        $a = Activity::firstOrFail();
        $this->get('/activites/'.$a->id)->assertOk();
        $this->get('/administration/activities/'.$a->id.'/edit')->assertOk();
        $this->post('/administration/activities', $this->eventData())->assertSessionHasErrors('starts_at');
        $this->put('/administration/activities/'.$a->id, $this->eventData(['capacity' => 7]))->assertSessionHasNoErrors();
        $this->assertSame(7, $a->fresh()->capacity);
        $this->delete('/administration/activities/'.$a->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('room_reservations', ['activity_id' => $a->id]);
        $this->assertModelMissing($a);
    }

    public function test_event_room_capacity_maintenance_and_future_dates(): void
    {
        $this->actingAs($this->admin)->post('/administration/activities', $this->eventData(['capacity' => 11]))->assertSessionHasErrors('participants');
        $this->post('/administration/activities', $this->eventData(['starts_at' => now()->subDay()]))->assertSessionHasErrors('starts_at');
        $this->room->update(['status' => 'maintenance']);
        $this->post('/administration/activities', $this->eventData())->assertSessionHasErrors('room_id');
        $this->post('/administration/activities', $this->eventData(['room_id' => null, 'location' => null]))->assertSessionHasErrors('location');
    }

    public function test_event_registration_waitlist_fifo_withdrawal_and_notification(): void
    {
        $a = $this->event();
        $s = app(ActivityService::class);
        $s->register($a, $this->reader);
        $s->register($a, $this->admin);
        $other = User::factory()->create();
        $s->register($a, $other);
        $this->assertSame('full', $a->fresh()->status);
        $this->assertSame(0, $a->places);
        $this->actingAs($this->reader)->post('/activites/'.$a->id.'/inscrire')->assertSessionHasErrors('operation');
        $r = $a->registrations()->where('user_id', $this->reader->id)->first();
        $this->delete('/inscriptions/'.$r->id)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('registrations', ['activity_id' => $a->id, 'user_id' => $this->admin->id, 'status' => 'confirmed']);
        $this->assertDatabaseHas('registrations', ['activity_id' => $a->id, 'user_id' => $other->id, 'status' => 'waiting']);
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_waiting_cancellation_does_not_promote_another_user(): void
    {
        $a = $this->event();
        $s = app(ActivityService::class);
        $s->register($a, $this->reader);
        $s->register($a, $this->admin);
        $r = $a->registrations()->where('user_id', $this->admin->id)->firstOrFail();
        $s->withdraw($r);
        $this->assertSame('confirmed', $a->registrations()->where('user_id', $this->reader->id)->value('status'));
        $this->assertSame('full', $a->fresh()->status);
    }

    public function test_event_becomes_planned_after_last_participant_withdraws(): void
    {
        $a = $this->event();
        $s = app(ActivityService::class);
        $s->register($a, $this->reader);
        $s->withdraw($a->registrations()->first());
        $this->assertSame('planned', $a->fresh()->status);
        $this->assertSame(1, $a->places);
    }

    public function test_event_cancellation_notifies_confirmed_and_waiting_users(): void
    {
        $a = $this->event();
        $s = app(ActivityService::class);
        $s->register($a, $this->reader);
        $s->register($a, $this->admin);
        $this->actingAs($this->admin)->delete('/administration/activities/'.$a->id)->assertSessionHasNoErrors();
        $this->assertSame(1, $this->reader->notifications()->count());
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_closed_registration_past_event_and_foreign_withdrawal_are_blocked(): void
    {
        $a = $this->event(['registration_open' => false]);
        $this->actingAs($this->reader)->post('/activites/'.$a->id.'/inscrire')->assertSessionHasErrors('operation');
        $a->update(['registration_open' => true]);
        app(ActivityService::class)->register($a, $this->reader);
        $r = $a->registrations()->first();
        $this->actingAs($this->admin)->delete('/inscriptions/'.$r->id)->assertForbidden();
        $a->update(['starts_at' => now()->subDay()]);
        $this->actingAs($this->reader)->post('/activites/'.$a->id.'/inscrire')->assertSessionHasErrors('operation');
        $this->delete('/inscriptions/'.$r->id)->assertSessionHasErrors('operation');
    }

    public function test_event_capacity_cannot_drop_below_confirmed_registrations(): void
    {
        $a = $this->event(['capacity' => 2]);
        app(ActivityService::class)->register($a, $this->reader);
        app(ActivityService::class)->register($a, $this->admin);
        $this->actingAs($this->admin)->put('/administration/activities/'.$a->id, $this->eventData(['capacity' => 1]))->assertSessionHasErrors('capacity');
    }

    public function test_profile_update_validates_email_and_current_password(): void
    {
        $this->actingAs($this->reader)->put('/profil', ['name' => 'Nom', 'first_name' => 'Prénom', 'email' => 'update@example.test'])->assertSessionHasNoErrors();
        $this->assertSame('Nom', $this->reader->fresh()->name);
        $this->put('/profil', ['name' => 'Nom', 'first_name' => 'Prénom', 'email' => $this->admin->email])->assertSessionHasErrors('email');
        $this->put('/profil', ['name' => 'Nom', 'first_name' => 'Prénom', 'email' => 'update@example.test', 'password' => 'NewPassword2026', 'password_confirmation' => 'NewPassword2026', 'current_password' => 'bad'])->assertSessionHasErrors('current_password');
    }

    public function test_member_crud_and_self_protection(): void
    {
        $data = ['name' => 'Membre', 'first_name' => 'Nouveau', 'email' => 'member@example.test', 'role' => 'lecteur', 'active' => 1, 'password' => 'Password2026', 'password_confirmation' => 'Password2026'];
        $this->actingAs($this->admin)->post('/administration/membres', $data)->assertSessionHasNoErrors();
        $u = User::where('email', $data['email'])->firstOrFail();
        $this->put('/administration/membres/'.$u->id, array_replace($data, ['active' => 0]))->assertSessionHasNoErrors();
        $this->assertFalse($u->fresh()->active);
        $this->delete('/administration/membres/'.$u->id)->assertSessionHasNoErrors();
        $this->delete('/administration/membres/'.$this->admin->id)->assertSessionHasErrors('operation');
        $this->put('/administration/membres/'.$this->admin->id, array_replace($data, ['email' => $this->admin->email]))->assertSessionHasErrors('role');
    }

    public function test_members_with_history_cannot_be_deleted(): void
    {
        app(CirculationService::class)->borrow($this->book, $this->reader);
        $this->actingAs($this->admin)->delete('/administration/membres/'.$this->reader->id)->assertSessionHasErrors('operation');
        $this->assertModelExists($this->reader);
    }

    public function test_dashboard_counts_titles_and_copies_and_refreshes(): void
    {
        $this->book->copies()->create(['code' => 'TEST-002']);
        $this->actingAs($this->admin)->get('/administration')->assertViewHas('titles', 1)->assertViewHas('total', 2)->assertViewHas('available', 2)->assertViewHas('loaned', 0);
        app(CirculationService::class)->borrow($this->book, $this->reader);
        $this->get('/administration')->assertViewHas('available', 1)->assertViewHas('loaned', 1);
    }

    public function test_notifications_can_be_read(): void
    {
        $this->reader->notify(new LibraryNotice('Test notification'));
        $this->actingAs($this->reader)->get('/notifications')->assertSee('Test notification');
        $this->post('/notifications/lues')->assertSessionHasNoErrors();
        $this->assertSame(0, $this->reader->unreadNotifications()->count());
    }

    public function test_isbn_is_normalized_before_uniqueness_check(): void
    {
        $this->actingAs($this->admin)->post('/administration/books', $this->bookData(['isbn' => '978-2-07-040850-4']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('books', ['isbn' => '9782070408504']);
        $this->post('/administration/books', $this->bookData())->assertSessionHasErrors('isbn');
    }

    public function test_event_capacity_increase_promotes_waitlist_in_order(): void
    {
        $a = $this->event();
        $s = app(ActivityService::class);
        $s->register($a, $this->reader);
        $s->register($a, $this->admin);
        $this->actingAs($this->admin)->put('/administration/activities/'.$a->id, $this->eventData(['capacity' => 2]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('registrations', ['activity_id' => $a->id, 'user_id' => $this->admin->id, 'status' => 'confirmed']);
        $this->assertSame('full', $a->fresh()->status);
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_event_room_reservation_blocks_a_client_booking_and_is_freed_on_move(): void
    {
        $a = app(ActivityService::class)->saveEvent($this->eventData(), $this->admin);
        $this->actingAs($this->reader)->post('/salles/'.$this->room->id.'/reserver', ['starts_at' => $a->starts_at->format('Y-m-d H:i:s'), 'ends_at' => $a->ends_at->format('Y-m-d H:i:s'), 'participants' => 1])->assertSessionHasErrors('starts_at');
        $this->actingAs($this->admin)->put('/administration/activities/'.$a->id, $this->eventData(['room_id' => null, 'location' => 'Amphithéâtre']))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('room_reservations', ['activity_id' => $a->id]);
    }

    public function test_confirmed_room_booking_blocks_event_creation(): void
    {
        $data = $this->eventData();
        $r = app(RoomService::class)->request($this->room, $this->reader, ['starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'participants' => 2]);
        app(RoomService::class)->decide($r, 'confirmed', null);
        $this->actingAs($this->admin)->post('/administration/activities', $data)->assertSessionHasErrors('starts_at');
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_room_cancel_releases_slot_and_confirmation_cannot_be_replayed(): void
    {
        $s = app(RoomService::class);
        $r = $s->request($this->room, $this->reader, $this->slot());
        $s->decide($r, 'confirmed', null);
        $this->actingAs($this->admin)->post('/administration/reservations-salles/'.$r->id.'/decision', ['status' => 'confirmed'])->assertSessionHasErrors('operation');
        $this->actingAs($this->reader)->delete('/reservations-salles/'.$r->id)->assertSessionHasNoErrors();
        $this->post('/salles/'.$this->room->id.'/reserver', $this->slot())->assertSessionHasNoErrors();
    }

    public function test_catalogue_searches_author_isbn_and_combines_category_filter(): void
    {
        $this->book->update(['isbn' => '9782070408504']);
        $category = Category::create(['name' => 'Informatique']);
        $this->actingAs($this->reader)->get('/catalogue?q=Saint-Exup')->assertSee('Le Petit Prince');
        $this->get('/catalogue?q=9782070408504')->assertSee('Le Petit Prince');
        $this->get('/catalogue?q=Petit&category='.$category->id)->assertDontSee('Le Petit Prince');
    }

    public function test_dashboard_empty_state_is_consistent(): void
    {
        $this->book->copies()->delete();
        $this->book->delete();
        $this->actingAs($this->admin)->get('/administration')->assertViewHas('titles', 0)->assertViewHas('total', 0)->assertViewHas('available', 0)->assertViewHas('unavailable', 0)->assertSee('Aucun livre disponible.');
    }

    public function test_profile_password_can_be_changed_with_correct_current_password(): void
    {
        $this->reader->update(['password' => 'OldPassword2026']);
        $this->actingAs($this->reader)->put('/profil', ['name' => $this->reader->name, 'first_name' => 'Nabil', 'email' => $this->reader->email, 'current_password' => 'OldPassword2026', 'password' => 'NewPassword2026', 'password_confirmation' => 'NewPassword2026'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPassword2026', $this->reader->fresh()->password));
    }

    public function test_reset_validation_does_not_consume_token_on_invalid_password(): void
    {
        $token = Password::createToken($this->reader);
        $this->post('/reinitialiser', ['email' => $this->reader->email, 'token' => $token, 'password' => 'short', 'password_confirmation' => 'different'])->assertSessionHasErrors('password');
        $this->assertTrue(Password::tokenExists($this->reader, $token));
    }

    public function test_planning_filters_validate_dates_and_can_use_an_end_date_alone(): void
    {
        $this->actingAs($this->admin)->get('/administration/reservations-salles?date=invalid')->assertSessionHasErrors('date');
        $this->get('/administration/reservations-salles?to=2027-01-01')->assertOk();
        $this->get('/administration/reservations-salles?from=2027-01-10&to=2027-01-01')->assertSessionHasErrors('to');
        foreach (['day', 'week', 'month'] as $view) {
            $this->get('/administration/reservations-salles?view='.$view)->assertOk();
        }
    }

    public function test_database_failure_shows_a_retry_page_without_technical_details(): void
    {
        Route::middleware('web')->get('/test-database-failure', function () {
            throw new QueryException('sqlite', 'select private_data', [], new \PDOException('private details'));
        });
        $this->get('/test-database-failure')->assertStatus(503)->assertSee('Réessayer')->assertDontSee('private_data')->assertDontSee('private details');
    }

    public function test_admin_command_validates_and_hashes_a_new_account(): void
    {
        $this->artisan('library:admin', ['email' => 'secure.admin@example.test'])
            ->expectsQuestion('Nom', 'Responsable')
            ->expectsQuestion('Prénom', 'Bibliothèque')
            ->expectsQuestion('Mot de passe (8 caractères, lettre et chiffre)', 'SecurePassword2026')
            ->expectsQuestion('Confirmer le mot de passe', 'SecurePassword2026')
            ->expectsOutput('Administrateur créé.')
            ->assertSuccessful();
        $user = User::where('email', 'secure.admin@example.test')->firstOrFail();
        $this->assertTrue($user->isAdmin());
        $this->assertTrue(Hash::check('SecurePassword2026', $user->password));
    }

    public function test_activity_confirmation_messages_are_french_utf8(): void
    {
        $this->actingAs($this->reader)->post('/propositions', ['title' => 'Club', 'description' => 'Description'])
            ->assertSessionHas('success', "Votre proposition d'activité a été envoyée avec succès.");
        $this->actingAs($this->admin)->post('/administration/activities', $this->eventData())
            ->assertSessionHas('success', 'Événement ajouté avec succès.');
    }

    public function test_calendar_includes_a_booking_that_spans_midnight(): void
    {
        $start = now()->addDays(3)->startOfDay()->addHours(23);
        $end = $start->copy()->addHours(2);
        $reservation = app(RoomService::class)->request($this->room, $this->reader, ['starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $end->format('Y-m-d H:i:s'), 'participants' => 1]);
        app(RoomService::class)->decide($reservation, 'confirmed', null);
        $date = $end->toDateString();
        $this->actingAs($this->reader)->get('/salles?date='.$date)->assertViewHas('rooms', fn ($rooms) => $rooms->first()->reservations->count() === 1);
        $this->actingAs($this->admin)->get('/administration/reservations-salles?view=day&date='.$date)->assertOk()->assertViewHas('calendarDays', fn ($days) => count($days) === 1)->assertSee('23:00')->assertSee('01:00');
        $this->get('/administration/reservations-salles?view=week&date='.$date)->assertViewHas('calendarDays', fn ($days) => count($days) === 7);
    }
}

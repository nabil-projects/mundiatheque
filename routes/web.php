<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\RoomController;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// Redirige l'utilisateur connecte vers son espace ou affiche la page d'accueil publique.
Route::get('/', fn () => auth()->check() ? redirect(auth()->user()->isAdmin() ? route('admin.dashboard') : route('books.index')) : view('welcome'))->name('home');

// ====================  @mohammed erraoui =====================
Route::middleware('guest')->group(function () {
    Route::get('/connexion', fn () => view('auth.login'))->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/inscription', fn () => view('auth.register'))->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/mot-de-passe-oublie', fn () => view('auth.forgot'))->name('password.request');
    Route::post('/mot-de-passe-oublie', [AuthController::class, 'forgot'])->middleware('throttle:5,1')->name('password.email');

    Route::get('/reinitialiser/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reinitialiser', [AuthController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});
 
// ====================  @mohammed erraoui =====================

// Routes protegees par authentification et verification du compte actif.
Route::middleware(['auth', 'auth.session', EnsureActive::class])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');
    Route::get('/catalogue', [BookController::class, 'index'])->name('books.index');
    Route::get('/livres/{book}', [BookController::class, 'show'])->name('books.show');
    Route::post('/livres/{book}/emprunter', [LoanController::class, 'borrow'])->name('books.borrow');
    // Conserve l'API historique des reservations de livres pour les donnees existantes.
    Route::post('/livres/{book}/reserver', [LoanController::class, 'reserve'])->name('books.reserve');
    Route::get('/mes-emprunts', [LoanController::class, 'index'])->name('loans.index');//
    Route::post('/emprunts/{loan}/prolonger', [LoanController::class, 'renew'])->name('loans.renew');
    Route::get('/mes-reservations', [RoomController::class, 'reservations'])->name('reservations.index');
    // Route historique non exposee dans l'interface, reservee aux reservations de livres.
    Route::delete('/reservations/{reservation}', [LoanController::class, 'cancel'])->name('reservations.cancel');
    Route::get('/salles', [RoomController::class, 'index'])->name('rooms.index');
    Route::post('/salles/{room}/reserver', [RoomController::class, 'request'])->name('rooms.request');
    Route::get('/mes-salles', [RoomController::class, 'reservations'])->name('rooms.reservations');
    Route::delete('/reservations-salles/{reservation}', [RoomController::class, 'cancel'])->name('rooms.cancel');
    Route::get('/activites', [ActivityController::class, 'index'])->name('activities.index');
    Route::get('/mes-activites', [ActivityController::class, 'mine'])->name('activities.mine');
    Route::post('/propositions', [ActivityController::class, 'propose'])->name('activities.propose');
    Route::get('/activites/{activity}', [ActivityController::class, 'show'])->name('activities.show');
    Route::post('/activites/{activity}/voter', [ActivityController::class, 'vote'])->name('activities.vote');
    Route::post('/activites/{activity}/inscrire', [ActivityController::class, 'register'])->name('activities.register');
    Route::delete('/inscriptions/{registration}', [ActivityController::class, 'withdraw'])->name('activities.withdraw');
    Route::get('/profil', [AccountController::class, 'profile'])->name('profile');
    Route::put('/profil', [AccountController::class, 'updateProfile']);
    Route::get('/notifications', [AccountController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/lues', [AccountController::class, 'readNotifications'])->name('notifications.read');
    // Toutes les routes suivantes exigent le role administrateur.
    Route::prefix('administration')->name('admin.')->middleware(EnsureAdmin::class)->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
        Route::resource('books', BookController::class)->except('show');
        Route::post('/books/{book}/archiver', [BookController::class, 'archive'])->name('books.archive');
        Route::get('/emprunts', [LoanController::class, 'index'])->name('loans');
        Route::post('/emprunts/{loan}/retour', [LoanController::class, 'returnLoan'])->name('loans.return');
        Route::resource('rooms', RoomController::class)->except(['show', 'index']);
        Route::get('/reservations-salles', [RoomController::class, 'reservations'])->name('rooms.reservations');
        Route::post('/reservations-salles/{reservation}/decision', [RoomController::class, 'decide'])->name('rooms.decide');
        Route::resource('activities', ActivityController::class)->except(['show', 'index']);
        Route::post('/activities/{activity}/moderer', [ActivityController::class, 'moderate'])->name('activities.moderate');
        Route::get('/membres', [AccountController::class, 'members'])->name('members');
        Route::get('/membres/ajouter', [AccountController::class, 'create'])->name('members.create');
        Route::post('/membres', [AccountController::class, 'store'])->name('members.store');
        Route::get('/membres/{member}/modifier', [AccountController::class, 'edit'])->name('members.edit');
        Route::put('/membres/{member}', [AccountController::class, 'update'])->name('members.update');
        Route::delete('/membres/{member}', [AccountController::class, 'destroy'])->name('members.destroy');
    });
});
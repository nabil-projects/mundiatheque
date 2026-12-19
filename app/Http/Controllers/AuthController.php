<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Authentifie un utilisateur actif et redirige selon son role.
    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required'], ['email.required' => 'Veuillez saisir une adresse mail valide', 'email.email' => 'Veuillez saisir une adresse mail valide']);
        if (! Auth::attempt($data + ['active' => true], $r->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Identifiants incorrects']);
        }
        $r->session()->regenerate();

        return redirect()->intended(auth()->user()->isAdmin() ? route('admin.dashboard') : route('books.index'));
    }

    // Cree un compte lecteur avec un mot de passe chiffre automatiquement par le modele.
    public function register(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:100', 'first_name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users', 'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);
        User::create($data);

        return redirect()->route('login')->with('success', 'Compte créé avec succès. Vous pouvez vous connecter.');
    }

    // Ferme la session et invalide le token de formulaire.
    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    // Envoie une reponse neutre afin de ne pas reveler l'existence d'un compte.
    public function forgot(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        Password::sendResetLink($r->only('email'));

        return back()->with('success', 'Si un compte est associé à cette adresse, un lien de réinitialisation vous sera envoyé.');
    }

    // Verifie le token avant d'afficher le formulaire de nouveau mot de passe.
    public function resetForm(Request $r, string $token)
    {
        $user = User::where('email', $r->query('email'))->first();
        if (! $user || ! Password::tokenExists($user, $token)) {
            return redirect()->route('password.request')->withErrors(['email' => 'Lien expiré ou invalide. Demandez un nouveau lien.']);
        }

        return view('auth.form', ['mode' => 'reset', 'token' => $token]);
    }

    // Remplace le mot de passe et invalide les sessions existantes.
    public function reset(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $u, string $password) {
            $u->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $u->id)->delete();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Lien expiré ou invalide. Demandez un nouveau lien.']);
        }

        return redirect()->route('login')->with('success', 'Mot de passe réinitialisé avec succès.');
    }
}

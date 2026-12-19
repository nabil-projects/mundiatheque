<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminSeeder extends Seeder
{
    // Insere le compte administrateur initial de l'application.
    public function run(): void
    {
        $localFile = __DIR__.'/admin.local.php';
        $credentials = is_file($localFile)
            ? require $localFile
            : config('library.seed_admin');

        if (blank($credentials['email']) && blank($credentials['password'])) {
            return;
        }

        $credentials = Validator::make($credentials, [
            'email' => 'required|email|max:255',
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
        ])->validate();

        $admin = User::firstOrCreate(['email' => $credentials['email']], [
            'name' => 'Administration',
            'first_name' => 'Équipe',
            'password' => $credentials['password'],
            'role' => 'admin',
            'active' => true,
        ]);

        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'Cette adresse est déjà utilisée par un compte lecteur.',
            ]);
        }
    }
}

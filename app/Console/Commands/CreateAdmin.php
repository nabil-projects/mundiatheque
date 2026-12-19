<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    // Signature et description de la commande d'administration.
    protected $signature = 'library:admin {email}';

    protected $description = 'Créer un administrateur avec un mot de passe saisi de manière masquée';

    // Valide les informations saisies puis cree le compte administrateur.
    public function handle(): int
    {
        $data = [
            'email' => $this->argument('email'),
            'name' => $this->ask('Nom'),
            'first_name' => $this->ask('Prénom'),
            'password' => $this->secret('Mot de passe (8 caractères, lettre et chiffre)'),
            'password_confirmation' => $this->secret('Confirmer le mot de passe'),
        ];
        $validator = Validator::make($data, [
            'email' => 'required|email|max:255|unique:users',
            'name' => 'required|string|max:100',
            'first_name' => 'required|string|max:100',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        unset($data['password_confirmation']);
        $user = new User;
        $user->forceFill($data + ['role' => 'admin', 'active' => true])->save();
        $this->info('Administrateur créé.');

        return self::SUCCESS;
    }
}

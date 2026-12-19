<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Console\Command;

class DemoAccounts extends Command
{
    // Signature et description de la commande de donnees de demonstration.
    protected $signature = 'library:demo';

    protected $description = 'Créer des comptes de démonstration, uniquement en local';

    // Cree les comptes et activites de demonstration uniquement en local.
    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Commande réservée à l’environnement local.');

            return self::FAILURE;
        }
        foreach ([['admin@mundiatheque.test', 'Administration', 'Équipe', 'admin'], ['lecteur@mundiatheque.test', 'Étudiant', 'Nabil', 'lecteur']] as [$email,$name,$first,$role]) {
            $u = User::firstOrNew(compact('email'));
            $u->forceFill(['name' => $name, 'first_name' => $first, 'role' => $role, 'active' => true, 'password' => 'MundiDemo2026!'])->save();
        }
        $admin = User::where('role', 'admin')->first();
        Activity::firstOrCreate(['title' => 'Club de lecture du campus'], ['description' => 'Un moment de partage autour de nos dernières lectures.', 'user_id' => $admin->id, 'kind' => 'event', 'status' => 'planned', 'starts_at' => now()->addDays(7)->setTime(14, 0), 'ends_at' => now()->addDays(7)->setTime(16, 0), 'location' => 'Espace culturel', 'capacity' => 20]);
        Activity::firstOrCreate(['title' => 'Atelier d’écriture créative'], ['description' => 'Proposons un atelier pour explorer les mots et les idées.', 'user_id' => $admin->id, 'kind' => 'proposal', 'status' => 'open', 'vote_deadline' => now()->addDays(5)]);
        $this->info('admin@mundiatheque.test / lecteur@mundiatheque.test — mot de passe : MundiDemo2026!');

        return self::SUCCESS;
    }
}

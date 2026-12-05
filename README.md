# Mundiatheque

Application de bibliothèque universitaire Mundiapolis, réalisée en **Laravel 12 / PHP 8.3**, avec une architecture **MVC**, des vues Blade en français et une base relationnelle.

La conception provient des quatre documents du projet : cahier des charges, charte, conception Merise et glossaire. La [matrice de couverture](docs/COUVERTURE.md) relie les besoins aux composants et aux tests.

## Installation locale

Prérequis : PHP 8.3 ou supérieur, Composer, extensions `pdo_sqlite` (ou `pdo_mysql`), `mbstring`, `openssl`, `fileinfo`, `dom`, `xml`, `curl` et `zip`.

```bash
git clone https://github.com/nabil-projects/mundiatheque.git
cd mundiatheque
composer run setup
php artisan library:demo
php artisan serve --host=127.0.0.1 --port=8000
```

Ouvrir [http://127.0.0.1:8000](http://127.0.0.1:8000).

`composer run setup` installe les dépendances, prépare `.env`, génère la clé, crée la base SQLite, lance les migrations et les données du catalogue, puis crée le lien des couvertures. Ne relancez pas `key:generate` sur une installation en production existante.

La présentation utilise Blade, du CSS et du JavaScript servis directement depuis `public/` : **aucune compilation Node n’est nécessaire**. Les interactions sont réalisées en JavaScript natif, sans dépendance externe.

### Comptes de démonstration

La commande `library:demo` fonctionne uniquement lorsque `APP_ENV=local`. Elle crée ou réinitialise ces deux comptes :

| Rôle | Adresse | Mot de passe local |
| --- | --- | --- |
| Administrateur | `admin@mundiatheque.test` | `MundiDemo2026!` |
| Lecteur | `lecteur@mundiatheque.test` | `MundiDemo2026!` |

Les données du catalogue sont fictives et modifiables. Le seeder principal ne crée aucun compte avec un mot de passe prédéfini.

Pour créer un administrateur via `php artisan db:seed`, renseignez `SEED_ADMIN_EMAIL` et `SEED_ADMIN_PASSWORD` dans `.env`. Choisissez un mot de passe d’au moins 8 caractères comprenant une lettre et un chiffre. Les prochaines exécutions du seeder conservent le compte et son mot de passe.

## Fonctionnalités

- Accueil, inscription en rôle Lecteur, connexion avec mémorisation, déconnexion, réinitialisation du mot de passe, profil.
- Catalogue avec recherche par titre, auteur ou ISBN, filtres, tri, pagination, détails et disponibilité calculée depuis les exemplaires.
- Gestion administrative des livres, couvertures, quantités, archivage, suppression avec conservation des historiques.
- Emprunts, échéances, retards, renouvellement conditionnel et retour enregistré par l’administrateur.
- Réservation d’un livre indisponible, file FIFO, retrait prioritaire et expiration automatique.
- Salles, équipements, capacité, maintenance, demandes, validation ou refus motivé, annulation, planning liste/jour/semaine/mois.
- Propositions d’activités, modération, votes uniques et clôture, conversion en événement avec seuil ou confirmation manuelle.
- Événements officiels, inscriptions, liste d’attente FIFO, désistement, promotion et notifications.
- Tableau de bord, gestion des membres, activation/désactivation et notifications persistantes.
- Thème clair/sombre, affichage mobile, confirmations avant les actions destructrices.

## Architecture MVC

```text
app/Models/             Entités Eloquent et relations issues de Merise
app/Http/Controllers/   Réception HTTP, validation et choix des vues
app/Http/Middleware/    Rôle administrateur et compte actif
app/Services/           Transactions métier : circulation, salles, activités
app/Notifications/     Notifications persistantes
resources/views/       Vues Blade, formulaires et composants communs
routes/web.php         Routes publiques, lecteur et administration
database/migrations/   Schéma relationnel et contraintes
database/seeders/      Catalogue et salles de démonstration
tests/Feature/         Tests HTTP, base de données et règles métier
```

Les services verrouillent les entités concernées dans des transactions avant d’attribuer un exemplaire, de confirmer une salle ou d’inscrire un participant. MySQL/InnoDB est conseillé pour une utilisation multiutilisateur en production ; SQLite facilite la démonstration et les tests. Les tests locaux ne constituent pas un test de charge ni un essai de concurrence sur MySQL.

### Correspondance Merise

`UTILISATEUR → users`, `LIVRE → books`, `CATEGORIE → categories`, `EXEMPLAIRE → copies`, `EMPRUNT → loans`, `RESERVATION_LIVRE → book_reservations`, `SALLE → rooms`, `RESERVATION_SALLE → room_reservations`, `EVENEMENT → activities`, `INSCRIPTION_EVENEMENT → registrations`, `JETON_REINITIALISATION → password_reset_tokens`.

Les propositions et événements partagent `activities` avec un discriminant `kind`. La table `votes` matérialise l’extension signalée dans les traitements Merise. `notifications` et les tables techniques Laravel complètent le modèle.

## Règles configurables

Les documents ne chiffrent pas toutes les durées. Les choix suivants sont centralisés dans `config/library.php` :

| Paramètre | Valeur initiale |
| --- | --- |
| Durée d’un emprunt | 14 jours |
| Prolongation | 14 jours, une seule fois |
| Retrait d’une réservation prête | 48 heures |
| Seuil de conversion d’une proposition | 10 votes |

Un renouvellement est refusé si l’emprunt est retourné, en retard, déjà renouvelé, si le livre est archivé ou si une réservation attend ce titre. Le retour physique est validé par un administrateur, conformément au MOT. Une demande de salle reste en attente jusqu’à validation administrative.

La suppression d’un livre ou d’un membre ayant un historique est refusée. Une salle ayant un historique est conservée et peut être placée en maintenance. La diminution du stock ne supprime que les exemplaires disponibles sans historique ; elle préserve les exemplaires empruntés ou réservés.

Le lien de réinitialisation expire après **30 minutes**, est à usage unique, remplace le précédent et invalide les sessions du compte lors de son utilisation.

## Expirations automatiques

Pendant la démonstration, ouvrir un second terminal :

```bash
php artisan schedule:work
```

Sur un serveur, planifier chaque minute :

```cron
* * * * * cd /chemin/mundiatheque && php artisan schedule:run >> /dev/null 2>&1
```

Sous Windows, utiliser le Planificateur de tâches avec `php artisan schedule:run` toutes les minutes. Un traitement manuel est également disponible : `php artisan library:expire`. Les contrôles de retrait et de vote refusent aussi les délais dépassés au moment de l’action.

## E-mails et notifications

Par défaut, `MAIL_MAILER=log` : les liens de réinitialisation sont écrits dans `storage/logs/laravel.log`. **Aucun e-mail réel n’est envoyé avec cette configuration.** Pour une livraison réelle, configurer un serveur SMTP dans `.env` avec `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` et `MAIL_FROM_ADDRESS`.

Les décisions de salle, les réservations prêtes/expirées, les promotions de liste d’attente et la suppression d’événements produisent des notifications visibles dans l’application. Ce choix respecte l’option de notification visuelle prévue dans le cahier des charges.

## Tests et qualité

```bash
php artisan test
php vendor/bin/pint --test
composer audit
```

PHPUnit utilise une base SQLite **en mémoire**, distincte de la base locale. La CI GitHub exécute les tests et Pint à chaque push ou pull request. Voir [le rapport de recette](docs/RECETTE.md) pour les résultats et les limites des vérifications.

## Mise en production

1. Configurer `.env` avec `APP_ENV=production`, `APP_DEBUG=false`, une URL HTTPS, la base MySQL et les paramètres SMTP.
2. Installer les dépendances avec `composer install --no-dev --optimize-autoloader` et générer une clé seulement pour une première installation.
3. Exécuter `php artisan migrate --force` puis `php artisan storage:link`.
4. Créer un vrai administrateur avec `php artisan library:admin votre.email@exemple.com`. Le mot de passe est saisi de manière masquée. Ne pas utiliser les comptes de démonstration.
5. Pointer le serveur web vers `public/`, rendre `storage/` et `bootstrap/cache/` inscriptibles, activer HTTPS et `SESSION_SECURE_COOKIE=true`.
6. Exécuter `php artisan optimize`, installer la tâche planifiée et prévoir les sauvegardes de base et de couvertures.

Le projet n’effectue aucune intégration avec un annuaire, un SSO ou un système réel de l’université : ces accès ne sont pas fournis par les documents. La connexion est locale par e-mail et mot de passe ; les boutons Google/Apple illustratifs des maquettes ne sont pas présentés comme des intégrations actives.

## Références techniques

[Documentation Laravel 12](https://laravel.com/docs/12.x), [réinitialisation des mots de passe](https://laravel.com/docs/12.x/passwords). L’illustration d’accueil est un asset généré pour ce projet ; les couvertures par défaut sont des compositions typographiques, remplaçables depuis la gestion des livres.

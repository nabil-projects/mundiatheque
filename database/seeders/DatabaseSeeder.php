<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Room;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Lance les seeders necessaires a l'initialisation de la base.
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        foreach (['Roman', 'Science-fiction', 'Informatique', 'Histoire', 'Développement personnel', 'Philosophie'] as $name) {
            Category::firstOrCreate(compact('name'));
        }
        foreach ([['Le Petit Prince', 'Antoine de Saint-Exupéry', 'Roman', 1943], ['1984', 'George Orwell', 'Science-fiction', 1949], ['Dune', 'Frank Herbert', 'Science-fiction', 1965], ['Sapiens', 'Yuval Noah Harari', 'Histoire', 2011], ['Clean Code', 'Robert C. Martin', 'Informatique', 2008], ['L’Alchimiste', 'Paulo Coelho', 'Roman', 1988], ['Les Misérables', 'Victor Hugo', 'Roman', 1862], ['Les Robots', 'Isaac Asimov', 'Science-fiction', 1950], ['L’Art de la guerre', 'Sun Tzu', 'Philosophie', 1900], ['Atomic Habits', 'James Clear', 'Développement personnel', 2018], ['Le Comte de Monte-Cristo', 'Alexandre Dumas', 'Roman', 1844], ['L’Étranger', 'Albert Camus', 'Roman', 1942], ['Les Fleurs du mal', 'Charles Baudelaire', 'Roman', 1857], ['Le Monde de Sophie', 'Jostein Gaarder', 'Philosophie', 1991]] as [$title,$author,$category,$year]) {
            $book = Book::firstOrCreate(['title' => $title], ['author' => $author, 'year' => $year, 'category_id' => Category::where('name', $category)->value('id'), 'description' => 'Découvrez « '.$title.' » de '.$author.', un ouvrage de notre collection universitaire.']);
            if (! $book->copies()->exists()) {
                for ($i = 1; $i <= 3; $i++) {
                    $book->copies()->create(['code' => 'MUN-'.$book->id.'-'.$i]);
                }
            }
        }
        foreach ([['Salle de Lecture A', 30, 'Vidéoprojecteur, Wi-Fi'], ['Salle d’Étude B', 10, 'Tableau blanc, Wi-Fi'], ['Salle Informatique', 20, '20 postes informatiques'], ['Salle de Réunion', 8, 'Tableau, visioconférence']] as [$name,$capacity,$equipment]) {
            Room::firstOrCreate(compact('name'), compact('capacity', 'equipment'));
        }
    }
}

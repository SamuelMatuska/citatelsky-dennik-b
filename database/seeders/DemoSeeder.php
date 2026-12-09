<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Library;
use App\Models\User;
use App\States\BookState;
use Illuminate\Database\Seeder;

// Ukážkový používateľ s knižnicou a 5 knihami; len ak sú nastavené DEMO_EMAIL a DEMO_PASSWORD.
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('demo.email');
        $password = config('demo.password');
        if (! $email || ! $password || User::where('email', $email)->exists()) {
            return;
        }

        $user = User::create(['email' => mb_strtolower($email), 'heslo_hash' => $password]);
        $library = Library::create(['id_pouzivatel' => $user->id_pouzivatel, 'nazov' => 'Domáca knižnica']);

        // [názov, autor, rok, id_zaner, strany, isbn, stav, prečítané strany]
        $books = [
            ['Dune', 'Frank Herbert', 1965, 4, 412, '9780441172719', BookState::READING, 156],
            ['Hobit', 'J. R. R. Tolkien', 1937, 3, 310, '9780547928227', BookState::READ, 0],
            ['1984', 'George Orwell', 1949, 1, 328, '9780451524935', BookState::TO_READ, 0],
            ['Rysavá jalovica', 'Martin Kukučín', 1885, 1, 96, null, BookState::UNREAD, 0],
            ['Saturnin', 'Zdeněk Jirotka', 1942, 1, 224, null, BookState::READING, 61],
        ];
        foreach ($books as [$title, $author, $year, $genre, $pages, $isbn, $state, $read]) {
            $book = Book::addTo($library, [
                'nazov' => $title, 'autor' => $author, 'rok_vydania' => $year, 'id_zaner' => $genre,
                'pocet_stran' => $pages, 'isbn' => $isbn,
            ], $state);
            if ($read > 0) {
                $book->recordPages($read);
            }
        }
    }
}

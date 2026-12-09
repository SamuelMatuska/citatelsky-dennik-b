<?php

namespace App\States;

use App\Models\Book;

// Prečítaná: entry / prečítané strany = počet strán, dátum dokončenia = dnes (S.26, S.27);
// exit / prečítané strany = 0, dátum dokončenia = prázdny (opätovné čítanie).
// Udalosť „zaznamenať strany“ sa v tomto stave zamieta (Book::recordPages).
class ReadState extends BookState
{
    public function id(): int
    {
        return self::READ;
    }

    public function key(): string
    {
        return 'read';
    }

    public function entry(Book $book): void
    {
        $book->precitane_strany = $book->pocet_stran;
        $book->datum_dokoncenia = now()->toDateString();
    }

    public function exit(Book $book): void
    {
        $book->precitane_strany = 0;
        $book->datum_dokoncenia = null;
    }
}

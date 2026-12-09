<?php

namespace App\States;

use App\Models\Book;

// Prečítaná: entry / prečítané strany = počet strán, dátum dokončenia = dnes (S.26, S.27);
// exit / dátum dokončenia = prázdny.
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
        $book->datum_dokoncenia = null;
    }
}

<?php

namespace App\States;

use App\Models\Book;
use App\Services\ReminderService;

// Čítam: exit / zruš pripomienky knihy (S.28).
class ReadingState extends BookState
{
    public function id(): int
    {
        return self::READING;
    }

    public function key(): string
    {
        return 'reading';
    }

    public function exit(Book $book): void
    {
        app(ReminderService::class)->cancelForBook($book);
    }

    public function afterPagesRecorded(Book $book): ?BookState
    {
        return $book->precitane_strany >= $book->pocet_stran ? new ReadState : null;
    }
}

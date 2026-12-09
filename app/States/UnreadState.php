<?php

namespace App\States;

use App\Models\Book;

// Neprečítaná: entry / prečítané strany = 0 (S.25).
class UnreadState extends BookState
{
    public function id(): int
    {
        return self::UNREAD;
    }

    public function key(): string
    {
        return 'unread';
    }

    public function entry(Book $book): void
    {
        $book->precitane_strany = 0;
    }

    public function afterPagesRecorded(Book $book): ?BookState
    {
        return $this->startedOrFinished($book);
    }
}

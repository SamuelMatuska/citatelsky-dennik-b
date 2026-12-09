<?php

namespace App\States;

use App\Models\Book;
use App\Models\Library;

// Na zozname na prečítanie: entry / priorita = počet kníh v zozname + 1 (S.30);
// exit / priorita = prázdna, prečísluj priority zoznamu (S.32).
// „Zoznam“ = všetky knihy používateľa v tomto stave, cez všetky jeho knižnice (S.29, S.30, S.32).
class ToReadState extends BookState
{
    public function id(): int
    {
        return self::TO_READ;
    }

    public function key(): string
    {
        return 'to_read';
    }

    public function entry(Book $book): void
    {
        $book->priorita = $this->list($book)->count() + 1;
    }

    public function exit(Book $book): void
    {
        $book->priorita = null;

        $this->list($book)->orderBy('priorita')->orderBy('id_kniha')->get()
            ->each(fn (Book $other, int $i) => $other->update(['priorita' => $i + 1]));
    }

    public function afterPagesRecorded(Book $book): ?BookState
    {
        return $this->startedOrFinished($book);
    }

    private function list(Book $book)
    {
        $owner = Library::whereKey($book->id_kniznica)->value('id_pouzivatel');

        return Book::query()
            ->whereIn('id_kniznica', Library::where('id_pouzivatel', $owner)->select('id_kniznica'))
            ->where('id_stav', self::TO_READ)
            ->when($book->exists, fn ($q) => $q->where('id_kniha', '!=', $book->id_kniha));
    }
}

<?php

namespace App\States;

use App\Models\Book;
use InvalidArgumentException;

/**
 * Stav knihy (SM.01), návrhový vzor State. Každý stav je trieda s vlastnými akciami:
 *  - entry(): vykoná sa pri vstupe do stavu,
 *  - exit(): vykoná sa pri opustení stavu,
 *  - afterPagesRecorded(): automatický prechod po udalosti „zaznamenať strany(n)“.
 * Kontext (Book) volá stav cez Book::changeState() a Book::recordPages().
 */
abstract class BookState
{
    public const UNREAD = 1;

    public const TO_READ = 2;

    public const READING = 3;

    public const READ = 4;

    /** Hodnota v číselníku stav_knihy.id_stav. */
    abstract public function id(): int;

    /** Kľúč stavu v API. */
    abstract public function key(): string;

    public function entry(Book $book): void {}

    public function exit(Book $book): void {}

    /**
     * Automatický prechod (S.38, S.39). Strany už sú v $book uložené, rozsah 0..počet strán je overený.
     * Vráti cieľový stav alebo null, ak sa stav nemení.
     */
    public function afterPagesRecorded(Book $book): ?BookState
    {
        return null;
    }

    public static function for(int $id): BookState
    {
        return match ($id) {
            self::UNREAD => new UnreadState,
            self::TO_READ => new ToReadState,
            self::READING => new ReadingState,
            self::READ => new ReadState,
            default => throw new InvalidArgumentException("Neznámy stav knihy: $id"),
        };
    }

    public static function fromKey(string $key): ?BookState
    {
        foreach (self::all() as $state) {
            if ($state->key() === $key) {
                return $state;
            }
        }

        return null;
    }

    /** @return list<BookState> */
    public static function all(): array
    {
        return array_map(fn (int $id) => self::for($id), [self::UNREAD, self::TO_READ, self::READING, self::READ]);
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_map(fn (BookState $s) => $s->key(), self::all());
    }

    /** Spoločné pravidlo oboch automatických prechodov z „neprečítaná“ a „na zozname“. */
    protected function startedOrFinished(Book $book): ?BookState
    {
        if ($book->precitane_strany >= $book->pocet_stran) {
            return new ReadState;
        }

        return $book->precitane_strany >= 1 ? new ReadingState : null;
    }
}

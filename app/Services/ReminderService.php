<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Reminder;
use App\States\BookState;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

// Pripomienky (SM.02). Odosielanie e-mailov a UI nie sú súčasťou prototypu.
class ReminderService
{
    /** Nastaviť pripomienku: čas je v budúcnosti ∧ kniha je v stave čítam. */
    public function schedule(Book $book, Carbon $at): Reminder
    {
        if ($book->id_stav !== BookState::READING) {
            throw new InvalidArgumentException('Pripomienku možno nastaviť len knihe v stave „čítam“.');
        }
        if (! $at->isFuture()) {
            throw new InvalidArgumentException('Čas pripomienky musí byť v budúcnosti.');
        }

        return Reminder::create([
            'id_kniha' => $book->id_kniha,
            'id_stav_pripomienky' => Reminder::PLANNED,
            'cas_pripomienky' => $at,
        ]);
    }

    /** Zrušiť pripomienku (UC.17 V1): pripomienka sa odstráni. */
    public function cancel(Reminder $reminder): void
    {
        $reminder->delete();
    }

    /** Kniha opustila stav čítam (S.28): zruší všetky jej pripomienky, naplánované aj s chybou odoslania. */
    public function cancelForBook(Book $book): void
    {
        Reminder::where('id_kniha', $book->id_kniha)->delete();
    }
}

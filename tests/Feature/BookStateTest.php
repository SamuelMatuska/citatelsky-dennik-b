<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Library;
use App\Models\Reminder;
use App\Models\User;
use App\Services\ReminderService;
use App\States\BookState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Stavový stroj knihy (SM.01), vzor State: každý stav × udalosť.
class BookStateTest extends TestCase
{
    use RefreshDatabase;

    private const UNREAD = 1;

    private const TO_READ = 2;

    private const READING = 3;

    private const READ = 4;

    private function book(int $state, int $pagesRead = 0, ?Library $library = null, array $extra = []): Book
    {
        return Book::factory()->for($library ?? Library::factory()->create(), 'library')->create(
            ['id_stav' => $state, 'precitane_strany' => $pagesRead, 'pocet_stran' => 400, ...$extra],
        );
    }

    public static function allStates(): array
    {
        return ['neprečítaná' => [1], 'na zozname' => [2], 'čítam' => [3], 'prečítaná' => [4]];
    }

    public function test_state_classes_map_ids_and_keys(): void
    {
        $expected = [1 => 'unread', 2 => 'to_read', 3 => 'reading', 4 => 'read'];
        foreach ($expected as $id => $key) {
            $this->assertSame($id, BookState::for($id)->id());
            $this->assertSame($key, BookState::for($id)->key());
            $this->assertSame($id, BookState::fromKey($key)->id());
        }
        $this->assertNull(BookState::fromKey('neexistuje'));
    }

    // --- ručné prechody: „zmeniť stav na X“, všetkých 12 dvojíc ---

    public static function manualTransitions(): array
    {
        $cases = [];
        foreach ([1, 2, 3, 4] as $from) {
            foreach ([1, 2, 3, 4] as $to) {
                if ($from !== $to) {
                    $cases["$from -> $to"] = [$from, $to];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('manualTransitions')]
    public function test_manual_transition_between_any_two_different_states(int $from, int $to): void
    {
        $book = $this->book($from, $from === self::READ ? 400 : 0, extra: $from === self::READ ? ['datum_dokoncenia' => '2026-01-01'] : []);

        $book->changeState($to);

        $this->assertSame($to, $book->fresh()->id_stav);
    }

    #[DataProvider('allStates')]
    public function test_changing_to_the_same_state_does_nothing(int $state): void
    {
        $book = $this->book($state, 120, extra: $state === self::TO_READ ? ['priorita' => 3] : []);
        $before = $book->fresh()->getAttributes();

        $book->changeState($state);

        $this->assertSame($before, $book->fresh()->getAttributes());
    }

    // --- entry / exit akcie ---

    public function test_unread_entry_resets_pages_read(): void
    {
        $book = $this->book(self::READING, 50);

        $book->changeState(self::UNREAD);

        $this->assertSame(0, $book->fresh()->precitane_strany);
    }

    public function test_to_read_entry_sets_priority_to_count_plus_one(): void
    {
        $library = Library::factory()->create();
        $this->book(self::TO_READ, 0, $library, ['priorita' => 1]);
        $this->book(self::TO_READ, 0, $library, ['priorita' => 2]);
        $this->book(self::TO_READ, 0, Library::factory()->create(), ['priorita' => 1]); // iná knižnica sa nepočíta
        $book = $this->book(self::UNREAD, 0, $library);

        $book->changeState(self::TO_READ);

        $this->assertSame(3, $book->fresh()->priorita);
    }

    public function test_to_read_list_spans_all_libraries_of_the_user(): void
    {
        $user = User::factory()->create();
        $first = Library::factory()->for($user, 'user')->create();
        $second = Library::factory()->for($user, 'user')->create();
        $a = $this->book(self::UNREAD, 0, $first);
        $b = $this->book(self::UNREAD, 0, $second);
        $c = $this->book(self::UNREAD, 0, $second);

        $a->changeState(self::TO_READ);
        $b->changeState(self::TO_READ);
        $this->assertSame(1, $a->fresh()->priorita);
        $this->assertSame(2, $b->fresh()->priorita);

        $c->changeState(self::TO_READ);
        $a->changeState(self::READING); // exit prečísluje zoznam aj cez knižnice
        $this->assertNull($a->fresh()->priorita);
        $this->assertSame(1, $b->fresh()->priorita);
        $this->assertSame(2, $c->fresh()->priorita);
    }

    public function test_to_read_exit_clears_priority_and_renumbers_the_list(): void
    {
        $library = Library::factory()->create();
        $a = $this->book(self::TO_READ, 0, $library, ['priorita' => 1]);
        $b = $this->book(self::TO_READ, 0, $library, ['priorita' => 2]);
        $c = $this->book(self::TO_READ, 0, $library, ['priorita' => 3]);

        $b->changeState(self::READING);

        $this->assertNull($b->fresh()->priorita);
        $this->assertSame(1, $a->fresh()->priorita);
        $this->assertSame(2, $c->fresh()->priorita);
    }

    public function test_reading_exit_cancels_the_books_reminders(): void
    {
        $book = $this->book(self::READING, 10);
        $other = $this->book(self::READING, 10);
        app(ReminderService::class)->schedule($book, Carbon::now()->addDay());
        app(ReminderService::class)->schedule($other, Carbon::now()->addDay());

        $book->changeState(self::TO_READ);

        $this->assertSame(0, Reminder::where('id_kniha', $book->id_kniha)->count());
        $this->assertSame(1, Reminder::where('id_kniha', $other->id_kniha)->count());
    }

    public function test_read_entry_fills_pages_and_sets_completion_date_to_today(): void
    {
        Carbon::setTestNow('2026-12-09 10:00:00');
        $book = $this->book(self::READING, 50);

        $book->changeState(self::READ);

        $fresh = $book->fresh();
        $this->assertSame(400, $fresh->precitane_strany);
        $this->assertSame('2026-12-09', $fresh->datum_dokoncenia->toDateString());
    }

    public function test_read_exit_resets_pages_and_clears_completion_date_for_rereading(): void
    {
        $book = $this->book(self::READ, 400, extra: ['datum_dokoncenia' => '2026-01-01']);

        $book->changeState(self::READING);

        $this->assertNull($book->fresh()->datum_dokoncenia);
        $this->assertSame(0, $book->fresh()->precitane_strany);
    }

    // --- automatické prechody: „zaznamenať strany(n)“ ---

    public static function recordPagesMatrix(): array
    {
        // [počiatočný stav, n, očakávaný stav]
        return [
            'neprečítaná, 0' => [1, 0, 1], 'neprečítaná, 1' => [1, 1, 3], 'neprečítaná, 399' => [1, 399, 3], 'neprečítaná, 400' => [1, 400, 4],
            'na zozname, 0' => [2, 0, 2], 'na zozname, 1' => [2, 1, 3], 'na zozname, 399' => [2, 399, 3], 'na zozname, 400' => [2, 400, 4],
            'čítam, 0' => [3, 0, 3], 'čítam, 1' => [3, 1, 3], 'čítam, 399' => [3, 399, 3], 'čítam, 400' => [3, 400, 4],
        ];
    }

    #[DataProvider('recordPagesMatrix')]
    public function test_recording_pages_transitions_automatically(int $from, int $n, int $expected): void
    {
        $book = $this->book($from, $from === self::READ ? 400 : 0, extra: $from === self::READ ? ['datum_dokoncenia' => '2026-01-01'] : []);

        $book->recordPages($n);

        $fresh = $book->fresh();
        $this->assertSame($expected, $fresh->id_stav);
        $this->assertSame($n, $fresh->precitane_strany);
    }

    public function test_recording_pages_in_read_state_is_rejected(): void
    {
        $book = $this->book(self::READ, 400, extra: ['datum_dokoncenia' => '2026-01-01']);

        foreach ([0, 100, 400] as $n) {
            try {
                $book->recordPages($n);
                $this->fail("n=$n malo byť odmietnuté");
            } catch (ValidationException $e) {
                $this->assertSame(['Kniha je prečítaná – na zaznamenanie strán zmeňte stav na Čítam.'], $e->errors()['pages_read']);
            }
        }
        $fresh = $book->fresh();
        $this->assertSame([self::READ, 400, '2026-01-01'], [$fresh->id_stav, $fresh->precitane_strany, $fresh->datum_dokoncenia->toDateString()]);
    }

    public function test_automatic_transition_runs_exit_and_entry_actions(): void
    {
        Carbon::setTestNow('2026-12-09 10:00:00');
        $library = Library::factory()->create();
        $first = $this->book(self::TO_READ, 0, $library, ['priorita' => 1]);
        $second = $this->book(self::TO_READ, 0, $library, ['priorita' => 2]);

        $first->recordPages(400);

        $this->assertSame(self::READ, $first->fresh()->id_stav);
        $this->assertNull($first->fresh()->priorita);
        $this->assertSame('2026-12-09', $first->fresh()->datum_dokoncenia->toDateString());
        $this->assertSame(1, $second->fresh()->priorita);
    }

    public function test_reading_to_read_by_pages_cancels_reminders(): void
    {
        $book = $this->book(self::READING, 100);
        app(ReminderService::class)->schedule($book, Carbon::now()->addDay());

        $book->recordPages(400);

        $this->assertSame(0, Reminder::count());
    }

    #[DataProvider('allStates')]
    public function test_pages_outside_range_are_rejected_in_every_state(int $state): void
    {
        $book = $this->book($state, $state === self::READ ? 400 : 20);

        foreach ([-1, 401] as $n) {
            try {
                $book->recordPages($n);
                $this->fail("n=$n malo byť odmietnuté");
            } catch (ValidationException) {
            }
        }
        $this->assertSame($state, $book->fresh()->id_stav);
        $this->assertSame($state === self::READ ? 400 : 20, $book->fresh()->precitane_strany);
    }

    // --- pridanie knihy: choice pseudostav ---

    public function test_adding_book_without_chosen_state_starts_unread(): void
    {
        $library = Library::factory()->create();

        $book = Book::addTo($library, ['id_zaner' => 4, 'nazov' => 'Dune', 'autor' => 'F. Herbert', 'rok_vydania' => 1965, 'pocet_stran' => 400]);

        $this->assertSame(self::UNREAD, $book->fresh()->id_stav);
        $this->assertSame(0, $book->fresh()->precitane_strany);
    }

    public function test_adding_book_with_chosen_state_runs_its_entry_action(): void
    {
        Carbon::setTestNow('2026-12-09 10:00:00');
        $library = Library::factory()->create();
        $data = ['id_zaner' => 4, 'nazov' => 'Dune', 'autor' => 'F. Herbert', 'rok_vydania' => 1965, 'pocet_stran' => 400];
        $this->book(self::TO_READ, 0, $library, ['priorita' => 1]);

        $toRead = Book::addTo($library, $data, self::TO_READ)->fresh();
        $read = Book::addTo($library, $data, self::READ)->fresh();
        $reading = Book::addTo($library, $data, self::READING)->fresh();

        $this->assertSame(2, $toRead->priorita);
        $this->assertSame([400, '2026-12-09'], [$read->precitane_strany, $read->datum_dokoncenia->toDateString()]);
        $this->assertSame([self::READING, 0], [$reading->id_stav, $reading->precitane_strany]);
    }

    // --- pripomienky (SM.02) ---

    public function test_reminder_can_be_scheduled_only_in_the_future_for_a_reading_book(): void
    {
        $service = app(ReminderService::class);
        $reading = $this->book(self::READING, 10);
        $unread = $this->book(self::UNREAD);

        $reminder = $service->schedule($reading, Carbon::now()->addHour());
        $this->assertSame(Reminder::PLANNED, $reminder->id_stav_pripomienky);

        foreach ([[$reading, Carbon::now()->subMinute()], [$unread, Carbon::now()->addHour()]] as [$book, $at]) {
            try {
                $service->schedule($book, $at);
                $this->fail('pripomienka mala byť odmietnutá');
            } catch (InvalidArgumentException) {
            }
        }
        $this->assertSame(1, Reminder::count());
    }

    public function test_deleting_a_book_deletes_its_reminders(): void
    {
        $book = $this->book(self::READING, 10);
        app(ReminderService::class)->schedule($book, Carbon::now()->addDay());

        $book->delete();

        $this->assertSame(0, Reminder::count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Library;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// S.31: zoznam na prečítanie (stav 2) cez všetky knižnice používateľa a zmena priority.
class ReadingListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Library $first;

    private Library $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->first = Library::factory()->for($this->user, 'user')->create();
        $this->second = Library::factory()->for($this->user, 'user')->create();
        $this->actingAs($this->user);
    }

    private function toRead(Library $library, int $priority, string $title = 'Dune'): Book
    {
        return Book::factory()->for($library, 'library')->create(['id_stav' => 2, 'priorita' => $priority, 'nazov' => $title]);
    }

    /** @return list<string> názvy kníh zoznamu v poradí priorít */
    private function titles(): array
    {
        return Book::where('id_stav', 2)->orderBy('priorita')->pluck('nazov')->all();
    }

    public function test_reading_list_spans_libraries_in_priority_order_and_only_to_read_books(): void
    {
        $c = $this->toRead($this->second, 3, 'C');
        $a = $this->toRead($this->first, 1, 'A');
        $b = $this->toRead($this->second, 2, 'B');
        Book::factory()->for($this->first, 'library')->create(['id_stav' => 1]);
        Book::factory()->for($this->first, 'library')->create(['id_stav' => 3, 'precitane_strany' => 5]);
        $this->toRead(Library::factory()->create(), 1, 'cudzia');

        $this->getJson('/api/reading-list')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.id', $a->id_kniha)
            ->assertJsonPath('1.id', $b->id_kniha)
            ->assertJsonPath('2.id', $c->id_kniha)
            ->assertJsonPath('1.priority', 2)
            ->assertJsonPath('1.status', 'to_read');
    }

    public function test_reading_list_is_empty_without_to_read_books(): void
    {
        $this->getJson('/api/reading-list')->assertOk()->assertExactJson([]);
    }

    public function test_moving_a_book_up_renumbers_the_others(): void
    {
        $this->toRead($this->first, 1, 'A');
        $this->toRead($this->second, 2, 'B');
        $c = $this->toRead($this->first, 3, 'C');

        $this->postJson("/api/books/{$c->id_kniha}/priority", ['priority' => 1])
            ->assertOk()->assertJson(['id' => $c->id_kniha, 'priority' => 1]);

        $this->assertSame(['C', 'A', 'B'], $this->titles());
        $this->assertSame([1, 2, 3], Book::where('id_stav', 2)->orderBy('priorita')->pluck('priorita')->all());
    }

    public function test_moving_a_book_down_and_to_the_same_position(): void
    {
        $a = $this->toRead($this->first, 1, 'A');
        $this->toRead($this->second, 2, 'B');
        $this->toRead($this->first, 3, 'C');

        $this->postJson("/api/books/{$a->id_kniha}/priority", ['priority' => 3])->assertOk()->assertJson(['priority' => 3]);
        $this->assertSame(['B', 'C', 'A'], $this->titles());

        $this->postJson("/api/books/{$a->id_kniha}/priority", ['priority' => 3])->assertOk();
        $this->assertSame(['B', 'C', 'A'], $this->titles());
        $this->assertSame([1, 2, 3], Book::where('id_stav', 2)->orderBy('priorita')->pluck('priorita')->all());
    }

    public function test_priority_outside_range_is_rejected(): void
    {
        $a = $this->toRead($this->first, 1, 'A');
        $this->toRead($this->second, 2, 'B');

        foreach ([0, 3, -1, 'x', null] as $bad) {
            $this->postJson("/api/books/{$a->id_kniha}/priority", ['priority' => $bad])
                ->assertUnprocessable()->assertJsonValidationErrors('priority');
        }
        $this->postJson("/api/books/{$a->id_kniha}/priority", [])->assertUnprocessable()->assertJsonValidationErrors('priority');
        $this->assertSame(['A', 'B'], $this->titles());
    }

    public function test_priority_of_a_book_outside_the_list_is_rejected(): void
    {
        $this->toRead($this->first, 1, 'A');
        $unread = Book::factory()->for($this->first, 'library')->create(['id_stav' => 1]);

        $this->postJson("/api/books/{$unread->id_kniha}/priority", ['priority' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('priority');
        $this->assertNull($unread->fresh()->priorita);
    }

    public function test_foreign_book_priority_is_404_and_untouched(): void
    {
        $stranger = Library::factory()->create();
        $foreign = $this->toRead($stranger, 1, 'cudzia');
        $this->toRead($stranger, 2, 'cudzia 2');

        $this->postJson("/api/books/{$foreign->id_kniha}/priority", ['priority' => 2])->assertNotFound();
        $this->assertSame(1, $foreign->fresh()->priorita);
    }

    public function test_guest_gets_401(): void
    {
        $book = $this->toRead($this->first, 1);
        auth()->logout();

        $this->getJson('/api/reading-list')->assertUnauthorized();
        $this->postJson("/api/books/{$book->id_kniha}/priority", ['priority' => 1])->assertUnauthorized();
    }
}

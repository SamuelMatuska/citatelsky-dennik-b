<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Library;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// CRUD kníh v knižnici prihláseného používateľa (pôvodných 8 testov kníh, prenesených na nové API).
class BookTest extends TestCase
{
    use RefreshDatabase;

    private Library $library;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->library = Library::factory()->for($user, 'user')->create();
        $this->actingAs($user);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Dune', 'author' => 'Frank Herbert', 'publish_year' => 1965,
            'genre' => 'sci-fi', 'pages' => 400,
        ], $overrides);
    }

    private function create(array $attributes = []): Book
    {
        return Book::factory()->for($this->library, 'library')->create($attributes);
    }

    private function url(string $suffix = ''): string
    {
        return "/api/libraries/{$this->library->id_kniznica}/books{$suffix}";
    }

    public function test_new_book_defaults_to_unread(): void
    {
        $this->postJson($this->url(), $this->payload())
            ->assertCreated()
            ->assertJson(['status' => 'unread', 'pages_read' => 0, 'percent' => 0, 'genre' => 'sci-fi', 'title' => 'Dune']);
        $this->assertDatabaseHas('kniha', ['id_kniznica' => $this->library->id_kniznica, 'nazov' => 'Dune', 'id_zaner' => 4, 'id_stav' => 1]);
    }

    public function test_new_book_can_start_in_a_chosen_state(): void
    {
        $this->postJson($this->url(), $this->payload(['status' => 'read']))
            ->assertCreated()->assertJson(['status' => 'read', 'pages_read' => 400, 'percent' => 100, 'completed_at' => now()->toDateString()]);
        $this->postJson($this->url(), $this->payload(['status' => 'to_read']))
            ->assertCreated()->assertJson(['status' => 'to_read', 'priority' => 1]);
        $this->postJson($this->url(), $this->payload(['status' => 'reading', 'pages_read' => 156]))
            ->assertCreated()->assertJson(['status' => 'reading', 'pages_read' => 156, 'percent' => 39]);
    }

    public function test_genre_must_be_from_fixed_list(): void
    {
        $this->postJson($this->url(), $this->payload(['genre' => 'horor']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('genre');
    }

    public function test_target_date_cannot_be_in_the_past(): void
    {
        $this->postJson($this->url(), $this->payload(['target_date' => now()->subDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('target_date');

        $this->postJson($this->url(), $this->payload(['target_date' => now()->toDateString()]))
            ->assertCreated()->assertJson(['target_date' => now()->toDateString()]);
        $book = $this->postJson($this->url(), $this->payload(['target_date' => now()->addDay()->toDateString()]))
            ->assertCreated()->json('id');

        $this->putJson("/api/books/$book", ['target_date' => now()->subDay()->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('target_date');
        $this->putJson("/api/books/$book", ['target_date' => null])->assertOk()->assertJson(['target_date' => null]);
    }

    public function test_user_cannot_exceed_the_book_limit_across_all_libraries(): void
    {
        config(['diary.max_books' => 2]);
        $other = Library::factory()->for($this->library->user, 'user')->create();
        $this->create();
        Book::factory()->for($other, 'library')->create();

        $this->postJson($this->url(), $this->payload())
            ->assertUnprocessable()->assertJsonPath('message', 'Dosiahli ste limit 10 000 kníh.');
        $this->postJson("/api/libraries/{$other->id_kniznica}/books", $this->payload())->assertUnprocessable();
        $this->assertSame(2, Book::count());

        // knihy iného používateľa sa nepočítajú
        $stranger = Library::factory()->create();
        Book::factory()->for($stranger, 'library')->count(3)->create();
        $this->assertSame(2, Book::whereIn('id_kniznica', [$this->library->id_kniznica, $other->id_kniznica])->count());

        // po zmazaní knihy sa dá pridať ďalšia
        $this->deleteJson('/api/books/'.Book::where('id_kniznica', $this->library->id_kniznica)->value('id_kniha'))->assertNoContent();
        $this->postJson($this->url(), $this->payload())->assertCreated();
    }

    public function test_book_limit_is_ten_thousand_by_default(): void
    {
        $this->assertSame(10000, config('diary.max_books'));
    }

    public function test_isbn_is_normalized_and_validated(): void
    {
        $this->postJson($this->url(), $this->payload(['isbn' => '978-0-441-17271-9']))
            ->assertCreated()->assertJson(['isbn' => '9780441172719']);
        $this->postJson($this->url(), $this->payload(['isbn' => '12345']))
            ->assertUnprocessable()->assertJsonValidationErrors('isbn');
    }

    public function test_required_fields_and_ranges(): void
    {
        $this->postJson($this->url(), [])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'author', 'publish_year', 'genre', 'pages']);
        $this->postJson($this->url(), $this->payload(['pages' => 0]))->assertUnprocessable()->assertJsonValidationErrors('pages');
        $this->postJson($this->url(), $this->payload(['publish_year' => now()->year + 1]))->assertUnprocessable()->assertJsonValidationErrors('publish_year');
        $this->postJson($this->url(), $this->payload(['status' => 'nic']))->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_reading_pages_switches_status_and_computes_percent(): void
    {
        $book = $this->create(['id_stav' => 2, 'priorita' => 1]);

        $this->putJson("/api/books/{$book->id_kniha}", ['pages_read' => 133])
            ->assertOk()->assertJson(['status' => 'reading', 'percent' => 33]);

        $this->putJson("/api/books/{$book->id_kniha}", ['pages_read' => 400])
            ->assertOk()->assertJson(['status' => 'read', 'percent' => 100]);
    }

    public function test_pages_read_cannot_exceed_pages(): void
    {
        $book = $this->create();

        $this->putJson("/api/books/{$book->id_kniha}", ['pages_read' => 401])
            ->assertUnprocessable()->assertJsonValidationErrors('pages_read');
        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 10, 'pages_read' => 0])->assertOk();
    }

    public function test_status_change_sets_pages(): void
    {
        $book = $this->create(['id_stav' => 3, 'precitane_strany' => 50]);

        $this->putJson("/api/books/{$book->id_kniha}", ['status' => 'read'])
            ->assertJson(['pages_read' => 400, 'percent' => 100]);
        $this->putJson("/api/books/{$book->id_kniha}", ['status' => 'unread'])
            ->assertJson(['pages_read' => 0, 'status' => 'unread']);
    }

    public function test_read_book_stays_read_when_page_count_is_edited(): void
    {
        $book = $this->create(['id_stav' => 4, 'precitane_strany' => 400]);

        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 420])
            ->assertJson(['status' => 'read', 'pages_read' => 420]);
    }

    public function test_page_count_cannot_drop_below_pages_already_read(): void
    {
        $book = $this->create(['id_stav' => 3, 'precitane_strany' => 200]);

        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 100])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages' => 'Počet strán nemôže byť menší ako počet prečítaných strán (200).']);
    }

    public function test_lowering_page_count_to_pages_read_finishes_the_book(): void
    {
        $book = $this->create(['id_stav' => 3, 'pocet_stran' => 96, 'precitane_strany' => 40]);

        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 40])
            ->assertOk()
            ->assertJson(['status' => 'read', 'pages' => 40, 'pages_read' => 40, 'percent' => 100, 'completed_at' => now()->toDateString()]);
    }

    public function test_page_count_below_pages_read_is_rejected_even_with_status_change(): void
    {
        $book = $this->create(['id_stav' => 3, 'pocet_stran' => 96, 'precitane_strany' => 40]);

        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 39, 'status' => 'to_read'])
            ->assertUnprocessable()->assertJsonValidationErrors('pages');
        $this->assertDatabaseHas('kniha', ['id_kniha' => $book->id_kniha, 'pocet_stran' => 96, 'id_stav' => 3]);
    }

    public function test_read_book_page_count_cannot_drop_below_pages_read(): void
    {
        $book = $this->create(['id_stav' => 4, 'pocet_stran' => 96, 'precitane_strany' => 96, 'datum_dokoncenia' => now()]);

        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages' => 'Počet strán nemôže byť menší ako počet prečítaných strán (96).']);
    }

    public function test_status_in_same_request_does_not_bypass_page_rules(): void
    {
        foreach (['reading', 'to_read'] as $status) {
            $book = $this->create(['id_stav' => 3, 'pocet_stran' => 96, 'precitane_strany' => 40]);
            $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 40, 'status' => $status])
                ->assertOk()->assertJson(['status' => 'read', 'pages_read' => 40, 'percent' => 100, 'priority' => null]);
        }

        $read = $this->create(['id_stav' => 4, 'pocet_stran' => 96, 'precitane_strany' => 96, 'datum_dokoncenia' => now()]);
        $this->putJson("/api/books/{$read->id_kniha}", ['pages' => 10, 'status' => 'read'])
            ->assertUnprocessable()->assertJsonValidationErrors('pages');
    }

    public function test_pages_read_with_status_in_same_request_is_recorded(): void
    {
        $put = fn (Book $b, array $body) => $this->putJson("/api/books/{$b->id_kniha}", $body);
        $reading = fn () => $this->create(['id_stav' => 3, 'pocet_stran' => 96, 'precitane_strany' => 40]);

        // 7a aj so zápisom strán a stavom v tej istej požiadavke
        $put($reading(), ['pages' => 40, 'pages_read' => 40, 'status' => 'reading'])->assertOk()->assertJson(['status' => 'read', 'pages_read' => 40]);
        // strany sa zapíšu aj pri status = aktuálny stav (S.39)
        $put($reading(), ['pages_read' => 96, 'status' => 'reading'])->assertOk()->assertJson(['status' => 'read', 'pages_read' => 96]);
        $put($reading(), ['pages_read' => 20, 'status' => 'reading'])->assertOk()->assertJson(['status' => 'reading', 'pages_read' => 20]);
        // výnimka 6a pri zápise strán platí aj so stavom
        $put($reading(), ['pages' => 30, 'pages_read' => 20, 'status' => 'reading'])->assertOk()->assertJson(['status' => 'reading', 'pages' => 30, 'pages_read' => 20]);
        // opätovné čítanie: prečítaná → čítam so zápisom strán
        $read = $this->create(['id_stav' => 4, 'pocet_stran' => 96, 'precitane_strany' => 96, 'datum_dokoncenia' => now()]);
        $put($read, ['pages_read' => 20, 'status' => 'reading'])->assertOk()->assertJson(['status' => 'reading', 'pages_read' => 20]);
    }

    public function test_page_count_change_only_triggers_finishing_transition(): void
    {
        // na zozname so stranami: zmena počtu strán stav nemení (iba 7a dokončí knihu)
        $book = $this->create(['id_stav' => 3, 'pocet_stran' => 96, 'precitane_strany' => 40]);
        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => 200, 'status' => 'to_read'])
            ->assertOk()->assertJson(['status' => 'to_read', 'pages' => 200, 'pages_read' => 40]);
        $this->putJson("/api/books/{$book->id_kniha}", ['pages' => '200'])
            ->assertOk()->assertJson(['status' => 'to_read', 'pages' => 200]);
    }

    public function test_dedicated_status_and_pages_endpoints(): void
    {
        $book = $this->create();

        $this->postJson("/api/books/{$book->id_kniha}/status", ['status' => 'to_read'])
            ->assertOk()->assertJson(['status' => 'to_read', 'priority' => 1]);
        $this->postJson("/api/books/{$book->id_kniha}/pages", ['pages_read' => 10])
            ->assertOk()->assertJson(['status' => 'reading', 'pages_read' => 10, 'priority' => null]);
        $this->postJson("/api/books/{$book->id_kniha}/pages", ['pages_read' => 999])
            ->assertUnprocessable()->assertJsonValidationErrors('pages_read');
        $this->postJson("/api/books/{$book->id_kniha}/status", ['status' => 'zle'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_recording_pages_for_a_read_book_returns_422_with_message(): void
    {
        $book = $this->create(['id_stav' => 4, 'precitane_strany' => 400, 'datum_dokoncenia' => '2026-01-01']);
        $message = 'Kniha je prečítaná – na zaznamenanie strán zmeňte stav na Čítam.';

        $this->postJson("/api/books/{$book->id_kniha}/pages", ['pages_read' => 100])
            ->assertUnprocessable()->assertJsonPath('message', $message)->assertJsonValidationErrors('pages_read');
        $this->putJson("/api/books/{$book->id_kniha}", ['pages_read' => 100])
            ->assertUnprocessable()->assertJsonPath('message', $message)->assertJsonValidationErrors('pages_read');
        $this->putJson("/api/books/{$book->id_kniha}", ['status' => 'read', 'pages_read' => 100])
            ->assertUnprocessable()->assertJsonPath('message', $message);

        $this->assertSame([4, 400], [$book->fresh()->id_stav, $book->fresh()->precitane_strany]);
    }

    public function test_leaving_read_state_via_api_resets_pages_and_completion_date(): void
    {
        $book = $this->create(['id_stav' => 4, 'precitane_strany' => 400, 'datum_dokoncenia' => '2026-01-01']);

        $this->postJson("/api/books/{$book->id_kniha}/status", ['status' => 'reading'])
            ->assertOk()->assertJson(['status' => 'reading', 'pages_read' => 0, 'percent' => 0, 'completed_at' => null]);
    }

    public function test_index_and_delete(): void
    {
        $book = $this->create();
        $other = Library::factory()->for($this->library->user, 'user')->create();
        Book::factory()->for($other, 'library')->create();

        $this->getJson($this->url())->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', $book->id_kniha);
        $this->deleteJson("/api/books/{$book->id_kniha}")->assertNoContent();
        $this->getJson($this->url())->assertJsonCount(0);
    }

    public function test_deleting_a_to_read_book_renumbers_the_remaining_priorities(): void
    {
        $other = Library::factory()->for($this->library->user, 'user')->create();
        $a = $this->create(['id_stav' => 2, 'priorita' => 1]);
        $b = Book::factory()->for($other, 'library')->create(['id_stav' => 2, 'priorita' => 2]);
        $c = $this->create(['id_stav' => 2, 'priorita' => 3]);

        $this->deleteJson("/api/books/{$b->id_kniha}")->assertNoContent();

        $this->assertSame([1, 2], Book::where('id_stav', 2)->orderBy('priorita')->pluck('priorita')->all());
        $this->assertSame(1, $a->fresh()->priorita);
        $this->assertSame(2, $c->fresh()->priorita);
    }

    public function test_book_can_be_shown_and_edited(): void
    {
        $book = $this->create();

        $this->getJson("/api/books/{$book->id_kniha}")->assertOk()->assertJson(['title' => 'Dune', 'genre' => 'sci-fi']);
        $this->putJson("/api/books/{$book->id_kniha}", ['title' => 'Mesiac', 'genre' => 'fantasy'])
            ->assertOk()->assertJson(['title' => 'Mesiac', 'genre' => 'fantasy', 'author' => 'Frank Herbert']);
    }
}

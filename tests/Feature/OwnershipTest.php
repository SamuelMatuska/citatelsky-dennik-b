<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Library;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Používateľ vidí a mení len svoje knižnice a knihy, cudzie sú pre neho neexistujúce (404).
class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    private Library $foreignLibrary;

    private Book $foreignBook;

    protected function setUp(): void
    {
        parent::setUp();
        $owner = User::factory()->create();
        $this->foreignLibrary = Library::factory()->for($owner, 'user')->create(['nazov' => 'Cudzia']);
        $this->foreignBook = Book::factory()->for($this->foreignLibrary, 'library')->create(['nazov' => 'Tajná kniha']);
        $this->actingAs(User::factory()->create());
    }

    public function test_foreign_library_is_not_listed(): void
    {
        $this->getJson('/api/libraries')->assertOk()->assertJsonCount(0);
    }

    public function test_foreign_library_books_cannot_be_listed_or_added(): void
    {
        $id = $this->foreignLibrary->id_kniznica;
        $payload = ['title' => 'X', 'author' => 'Y', 'publish_year' => 2000, 'genre' => 'iný', 'pages' => 10];

        $this->getJson("/api/libraries/$id/books")->assertNotFound();
        $this->postJson("/api/libraries/$id/books", $payload)->assertNotFound();
        $this->assertSame(1, Book::count());
    }

    public function test_foreign_book_cannot_be_read_changed_or_deleted(): void
    {
        $id = $this->foreignBook->id_kniha;

        $this->getJson("/api/books/$id")->assertNotFound();
        $this->putJson("/api/books/$id", ['title' => 'Prepísané'])->assertNotFound();
        $this->postJson("/api/books/$id/status", ['status' => 'read'])->assertNotFound();
        $this->postJson("/api/books/$id/pages", ['pages_read' => 5])->assertNotFound();
        $this->deleteJson("/api/books/$id")->assertNotFound();

        $this->assertDatabaseHas('kniha', ['id_kniha' => $id, 'nazov' => 'Tajná kniha', 'id_stav' => 1, 'precitane_strany' => 0]);
    }

    public function test_guest_gets_401_not_404_on_book_routes(): void
    {
        auth()->logout();
        $id = $this->foreignBook->id_kniha;

        $this->getJson("/api/libraries/{$this->foreignLibrary->id_kniznica}/books")->assertUnauthorized();
        $this->putJson("/api/books/$id", ['title' => 'X'])->assertUnauthorized();
        $this->deleteJson("/api/books/$id")->assertUnauthorized();
    }

    public function test_owner_still_has_access(): void
    {
        $this->actingAs($this->foreignLibrary->user);

        $this->getJson("/api/libraries/{$this->foreignLibrary->id_kniznica}/books")->assertOk()->assertJsonCount(1);
        $this->getJson("/api/books/{$this->foreignBook->id_kniha}")->assertOk()->assertJsonPath('title', 'Tajná kniha');
    }
}

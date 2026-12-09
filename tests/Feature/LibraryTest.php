<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Library;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_creates_a_library_and_sees_it_in_the_list(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson('/api/libraries', ['name' => '  Doma  '])
            ->assertCreated()
            ->assertJson(['name' => 'Doma', 'books_count' => 0]);

        $this->getJson('/api/libraries')->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Doma');
        $this->assertDatabaseHas('kniznica', ['id_pouzivatel' => $user->id_pouzivatel, 'nazov' => 'Doma']);
    }

    public function test_library_list_counts_books(): void
    {
        $this->actingAs($user = User::factory()->create());
        $library = Library::factory()->for($user, 'user')->create();
        Book::factory()->count(2)->for($library, 'library')->create();

        $this->getJson('/api/libraries')->assertJsonPath('0.books_count', 2);
    }

    public function test_name_is_required_and_limited_to_100_characters(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/libraries', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/libraries', ['name' => str_repeat('a', 101)])->assertUnprocessable();
        $this->postJson('/api/libraries', ['name' => str_repeat('a', 100)])->assertCreated();
    }

    public function test_name_is_unique_per_user_only(): void
    {
        $this->actingAs($user = User::factory()->create());
        Library::factory()->for($user, 'user')->create(['nazov' => 'Doma']);
        Library::factory()->for(User::factory(), 'user')->create(['nazov' => 'Škola']);

        $this->postJson('/api/libraries', ['name' => 'Doma'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/libraries', ['name' => 'Škola'])->assertCreated();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_search_by_title_maps_results(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response(['docs' => [[
            'title' => 'Dune', 'author_name' => ['Frank Herbert'], 'first_publish_year' => 1965,
            'number_of_pages_median' => 412, 'isbn' => ['0441172717', '9780441172719'],
        ]]])]);

        $this->getJson('/api/catalog/search?title=dune')
            ->assertOk()
            ->assertExactJson(['results' => [[
                'title' => 'Dune', 'author' => 'Frank Herbert', 'publish_year' => 1965,
                'pages' => 412, 'isbn' => '9780441172719',
            ]]]);
    }

    public function test_results_are_limited_to_ten(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response(['docs' => array_fill(0, 15, ['title' => 'X'])])]);

        $this->getJson('/api/catalog/search?title=x')->assertOk()->assertJsonCount(10, 'results');
    }

    public function test_invalid_isbn_length_is_rejected(): void
    {
        Http::fake();

        $this->getJson('/api/catalog/search?isbn=123456789')->assertUnprocessable();
        Http::assertNothingSent();
    }

    /** TC.06.2: 9 a 14 číslic odmietne bez volania katalógu, 10 číslic prijme a katalóg zavolá. */
    public function test_tc_06_2_isbn_length_boundaries(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response(['docs' => [[
            'title' => 'Malý princ', 'author_name' => ['Antoine de Saint-Exupéry'], 'first_publish_year' => 1943,
        ]]])]);

        $this->getJson('/api/catalog/search?isbn=123456789')
            ->assertUnprocessable()->assertJsonPath('message', 'ISBN musí mať 10 alebo 13 číslic.');
        $this->getJson('/api/catalog/search?isbn=97880556011345')
            ->assertUnprocessable()->assertJsonPath('message', 'ISBN musí mať 10 alebo 13 číslic.');
        Http::assertNothingSent();

        $this->getJson('/api/catalog/search?isbn=8055601134')
            ->assertOk()->assertJsonPath('results.0.title', 'Malý princ');
        Http::assertSentCount(1);
    }

    public function test_isbn_with_hyphens_is_accepted(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response(['docs' => [['title' => 'Dune']]])]);

        $this->getJson('/api/catalog/search?isbn=978-0-441-17271-9')
            ->assertOk()->assertJsonPath('results.0.isbn', '9780441172719');
    }

    public function test_no_results_returns_404(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response(['docs' => []])]);

        $this->getJson('/api/catalog/search?title=nic')->assertNotFound();
    }

    public function test_unavailable_catalog_returns_503(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->getJson('/api/catalog/search?title=dune')->assertStatus(503);
    }
}

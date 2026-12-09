<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_user_with_hashed_password_and_logs_in(): void
    {
        $this->postJson('/api/auth/register', ['email' => 'Jana@Example.com', 'password' => 'tajne-heslo'])
            ->assertCreated()
            ->assertJsonPath('user.email', 'jana@example.com');

        $user = User::where('email', 'jana@example.com')->firstOrFail();
        $this->assertNotSame('tajne-heslo', $user->heslo_hash);
        $this->assertTrue(Hash::check('tajne-heslo', $user->heslo_hash));
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('user.email', 'jana@example.com');
    }

    public function test_password_must_have_at_least_8_characters(): void
    {
        $this->postJson('/api/auth/register', ['email' => 'a@example.com', 'password' => '1234567'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/register', ['email' => 'a@example.com', 'password' => '12345678'])
            ->assertCreated();
    }

    public function test_email_must_be_valid_and_unique(): void
    {
        $this->postJson('/api/auth/register', ['email' => 'nie-email', 'password' => 'tajne-heslo'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        User::factory()->create(['email' => 'jana@example.com']);
        $this->postJson('/api/auth/register', ['email' => 'JANA@example.com', 'password' => 'tajne-heslo'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_login_with_correct_credentials(): void
    {
        User::factory()->create(['email' => 'jana@example.com', 'heslo_hash' => Hash::make('tajne-heslo')]);

        $this->postJson('/api/auth/login', ['email' => 'jana@example.com', 'password' => 'tajne-heslo'])
            ->assertOk()->assertJsonPath('user.email', 'jana@example.com');
        $this->getJson('/api/auth/me')->assertJsonPath('user.email', 'jana@example.com');
    }

    public function test_login_with_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'jana@example.com', 'heslo_hash' => Hash::make('tajne-heslo')]);

        $this->postJson('/api/auth/login', ['email' => 'jana@example.com', 'password' => 'zle-heslo'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->getJson('/api/auth/me')->assertJsonPath('user', null);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('user', null);
    }

    public function test_guest_cannot_use_the_api(): void
    {
        $this->getJson('/api/libraries')->assertUnauthorized();
        $this->postJson('/api/libraries', ['name' => 'Doma'])->assertUnauthorized();
        $this->getJson('/api/catalog/search?title=dune')->assertUnauthorized();
    }
}

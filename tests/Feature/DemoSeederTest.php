<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_without_demo_credentials_no_user_is_created(): void
    {
        config(['demo.email' => null, 'demo.password' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_demo_user_with_library_and_books_is_created_once(): void
    {
        config(['demo.email' => 'demo@example.com', 'demo.password' => 'demo-heslo-1']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'demo@example.com')->sole();
        $this->assertTrue(Hash::check('demo-heslo-1', $user->heslo_hash));
        $this->assertSame(1, $user->libraries()->count());
        $this->assertSame(5, $user->libraries()->first()->books()->count());
        $this->assertSame(11, DB::table('zaner')->count());
    }
}

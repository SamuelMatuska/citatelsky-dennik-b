<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $hash = null;

    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            // Hash sa počíta raz na celý beh testov, inak by bcrypt spomaľoval každý test.
            'heslo_hash' => static::$hash ??= Hash::make('heslo1234'),
        ];
    }
}

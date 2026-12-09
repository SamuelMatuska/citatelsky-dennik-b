<?php

namespace Database\Factories;

use App\Models\Library;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Library> */
class LibraryFactory extends Factory
{
    protected $model = Library::class;

    public function definition(): array
    {
        return [
            'id_pouzivatel' => User::factory(),
            'nazov' => fake()->unique()->words(2, true),
        ];
    }
}

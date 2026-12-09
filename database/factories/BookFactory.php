<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Library;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Book> */
class BookFactory extends Factory
{
    protected $model = Book::class;

    // Priama tvorba bez stavových akcií (entry), podľa zadaných hodnôt: id_stav 1–4.
    public function definition(): array
    {
        return [
            'id_kniznica' => Library::factory(),
            'id_zaner' => 4,
            'id_stav' => 1,
            'nazov' => 'Dune',
            'autor' => 'Frank Herbert',
            'rok_vydania' => 1965,
            'pocet_stran' => 400,
            'precitane_strany' => 0,
        ];
    }
}

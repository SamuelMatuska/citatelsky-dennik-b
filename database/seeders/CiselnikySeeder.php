<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Číselníky: žánre, stavy knihy, stavy pripomienky. Opakované spustenie je bezpečné (upsert).
class CiselnikySeeder extends Seeder
{
    public const ZANRE = [
        1 => 'beletria', 2 => 'detektívka', 3 => 'fantasy', 4 => 'sci-fi', 5 => 'romantika',
        6 => 'historická literatúra', 7 => 'biografia', 8 => 'poézia', 9 => 'odborná literatúra',
        10 => 'detská literatúra', 11 => 'iný',
    ];

    public const STAVY_KNIHY = [1 => 'neprečítaná', 2 => 'na zozname na prečítanie', 3 => 'čítam', 4 => 'prečítaná'];

    public const STAVY_PRIPOMIENKY = [1 => 'naplánovaná', 2 => 'chyba odoslania'];

    public function run(): void
    {
        $this->fill('zaner', 'id_zaner', self::ZANRE);
        $this->fill('stav_knihy', 'id_stav', self::STAVY_KNIHY);
        $this->fill('stav_pripomienky', 'id_stav_pripomienky', self::STAVY_PRIPOMIENKY);
    }

    private function fill(string $table, string $key, array $values): void
    {
        $rows = [];
        foreach ($values as $id => $nazov) {
            $rows[] = [$key => $id, 'nazov' => $nazov];
        }
        DB::table($table)->upsert($rows, [$key], ['nazov']);
    }
}

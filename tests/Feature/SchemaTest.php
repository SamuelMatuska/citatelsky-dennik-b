<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// Fyzický model podľa specifikácie: názvy tabuliek a stĺpcov 1:1, číselníky naseedované.
class SchemaTest extends TestCase
{
    use RefreshDatabase;

    private const COLUMNS = [
        'pouzivatel' => ['id_pouzivatel', 'email', 'heslo_hash'],
        'kniznica' => ['id_kniznica', 'id_pouzivatel', 'nazov'],
        'zaner' => ['id_zaner', 'nazov'],
        'stav_knihy' => ['id_stav', 'nazov'],
        'kniha' => [
            'id_kniha', 'id_kniznica', 'id_zaner', 'id_stav', 'nazov', 'autor', 'rok_vydania', 'pocet_stran',
            'isbn', 'precitane_strany', 'datum_dokoncenia', 'cielovy_datum', 'priorita',
        ],
        'poznamka' => ['id_poznamka', 'id_kniha', 'text', 'vytvorena'],
        'stav_pripomienky' => ['id_stav_pripomienky', 'nazov'],
        'pripomienka' => ['id_pripomienka', 'id_kniha', 'id_stav_pripomienky', 'cas_pripomienky'],
        'zoznam_odporucani' => ['id_zoznam', 'id_vlastnik', 'nazov'],
        'polozka_zoznamu' => ['id_zoznam', 'id_kniha'],
        'zdielanie' => ['id_zoznam', 'id_pouzivatel'],
    ];

    public function test_tables_and_columns_match_the_physical_model(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "chýba tabuľka $table");
            $this->assertEqualsCanonicalizing($columns, Schema::getColumnListing($table), "stĺpce tabuľky $table");
        }
    }

    public function test_database_has_only_model_tables_and_migrations(): void
    {
        $tables = collect(Schema::getTables())->pluck('name')->all();

        $this->assertEqualsCanonicalizing([...array_keys(self::COLUMNS), 'migrations'], $tables);
    }

    public function test_lookup_tables_are_seeded(): void
    {
        $this->assertSame(11, DB::table('zaner')->count());
        $this->assertSame('sci-fi', DB::table('zaner')->where('id_zaner', 4)->value('nazov'));
        $this->assertSame(
            ['neprečítaná', 'na zozname na prečítanie', 'čítam', 'prečítaná'],
            DB::table('stav_knihy')->orderBy('id_stav')->pluck('nazov')->all(),
        );
        $this->assertSame(
            ['naplánovaná', 'chyba odoslania'],
            DB::table('stav_pripomienky')->orderBy('id_stav_pripomienky')->pluck('nazov')->all(),
        );
    }

    public function test_session_does_not_use_the_database(): void
    {
        $this->assertSame('cookie', config('session.driver'));
        $this->assertSame('sync', config('queue.default'));
    }
}

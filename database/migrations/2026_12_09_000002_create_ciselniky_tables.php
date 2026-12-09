<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'zaner' => 'id_zaner',
            'stav_knihy' => 'id_stav',
            'stav_pripomienky' => 'id_stav_pripomienky',
        ] as $table => $key) {
            Schema::create($table, function (Blueprint $t) use ($key) {
                $t->unsignedTinyInteger($key)->primary();
                $t->string('nazov', 50)->unique();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stav_pripomienky');
        Schema::dropIfExists('stav_knihy');
        Schema::dropIfExists('zaner');
    }
};

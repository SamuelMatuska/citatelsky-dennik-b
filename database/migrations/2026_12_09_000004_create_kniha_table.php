<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kniha', function (Blueprint $t) {
            $t->increments('id_kniha');
            $t->unsignedInteger('id_kniznica')->index();
            $t->unsignedTinyInteger('id_zaner')->index();
            $t->unsignedTinyInteger('id_stav')->default(1)->index();
            $t->string('nazov', 255);
            $t->string('autor', 255);
            $t->smallInteger('rok_vydania');
            $t->unsignedInteger('pocet_stran');
            $t->string('isbn', 13)->nullable();
            $t->unsignedInteger('precitane_strany')->default(0);
            $t->date('datum_dokoncenia')->nullable();
            $t->date('cielovy_datum')->nullable();
            $t->unsignedInteger('priorita')->nullable();

            $t->foreign('id_kniznica')->references('id_kniznica')->on('kniznica')->cascadeOnDelete();
            $t->foreign('id_zaner')->references('id_zaner')->on('zaner')->restrictOnDelete();
            $t->foreign('id_stav')->references('id_stav')->on('stav_knihy')->restrictOnDelete();
        });

        // CHECK obmedzenia (SQLite v testoch ich cez ALTER TABLE nevie pridať).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE kniha ADD CONSTRAINT chk_kniha_pocet_stran CHECK (pocet_stran >= 1)');
            DB::statement('ALTER TABLE kniha ADD CONSTRAINT chk_kniha_precitane CHECK (precitane_strany <= pocet_stran)');
            DB::statement('ALTER TABLE kniha ADD CONSTRAINT chk_kniha_priorita CHECK (priorita IS NULL OR priorita >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kniha');
    }
};

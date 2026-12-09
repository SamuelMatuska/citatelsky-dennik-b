<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poznamka', function (Blueprint $t) {
            $t->increments('id_poznamka');
            $t->unsignedInteger('id_kniha')->index();
            $t->text('text');
            $t->dateTime('vytvorena');

            $t->foreign('id_kniha')->references('id_kniha')->on('kniha')->cascadeOnDelete();
        });

        Schema::create('pripomienka', function (Blueprint $t) {
            $t->increments('id_pripomienka');
            $t->unsignedInteger('id_kniha')->index();
            $t->unsignedTinyInteger('id_stav_pripomienky')->default(1)->index();
            $t->dateTime('cas_pripomienky');

            $t->foreign('id_kniha')->references('id_kniha')->on('kniha')->cascadeOnDelete();
            $t->foreign('id_stav_pripomienky')->references('id_stav_pripomienky')->on('stav_pripomienky')->restrictOnDelete();
        });

        Schema::create('zoznam_odporucani', function (Blueprint $t) {
            $t->increments('id_zoznam');
            $t->unsignedInteger('id_vlastnik')->index();
            $t->string('nazov', 100);

            $t->foreign('id_vlastnik')->references('id_pouzivatel')->on('pouzivatel')->cascadeOnDelete();
        });

        Schema::create('polozka_zoznamu', function (Blueprint $t) {
            $t->unsignedInteger('id_zoznam');
            $t->unsignedInteger('id_kniha')->index();

            $t->primary(['id_zoznam', 'id_kniha']);
            $t->foreign('id_zoznam')->references('id_zoznam')->on('zoznam_odporucani')->cascadeOnDelete();
            $t->foreign('id_kniha')->references('id_kniha')->on('kniha')->cascadeOnDelete();
        });

        Schema::create('zdielanie', function (Blueprint $t) {
            $t->unsignedInteger('id_zoznam');
            $t->unsignedInteger('id_pouzivatel')->index();

            $t->primary(['id_zoznam', 'id_pouzivatel']);
            $t->foreign('id_zoznam')->references('id_zoznam')->on('zoznam_odporucani')->cascadeOnDelete();
            $t->foreign('id_pouzivatel')->references('id_pouzivatel')->on('pouzivatel')->cascadeOnDelete();
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE poznamka ADD CONSTRAINT chk_poznamka_text CHECK (CHAR_LENGTH(text) BETWEEN 1 AND 5000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('zdielanie');
        Schema::dropIfExists('polozka_zoznamu');
        Schema::dropIfExists('zoznam_odporucani');
        Schema::dropIfExists('pripomienka');
        Schema::dropIfExists('poznamka');
    }
};

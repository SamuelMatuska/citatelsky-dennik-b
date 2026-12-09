<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pouzivatel', function (Blueprint $t) {
            $t->increments('id_pouzivatel');
            $t->string('email', 254)->unique();
            $t->string('heslo_hash', 255);
        });

        Schema::create('kniznica', function (Blueprint $t) {
            $t->increments('id_kniznica');
            $t->unsignedInteger('id_pouzivatel');
            $t->string('nazov', 100);

            $t->foreign('id_pouzivatel')->references('id_pouzivatel')->on('pouzivatel')->cascadeOnDelete();
            $t->unique(['id_pouzivatel', 'nazov']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kniznica');
        Schema::dropIfExists('pouzivatel');
    }
};

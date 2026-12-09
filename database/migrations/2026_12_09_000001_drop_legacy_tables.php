<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// Staré tabuľky z prvej verzie (books + štandardné laravelovské users/sessions/cache/jobs).
// Na čerstvej databáze sa nič nestane, na starej ich nahradí fyzický model.
return new class extends Migration
{
    private const LEGACY = [
        'books', 'users', 'password_reset_tokens', 'sessions',
        'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::LEGACY as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Staré tabuľky sa nevracajú.
    }
};

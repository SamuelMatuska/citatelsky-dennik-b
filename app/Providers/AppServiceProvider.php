<?php

namespace App\Providers;

use App\Models\Book;
use App\Models\Library;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        // Vlastníctvo: knižnica a kniha sa nájdu len medzi záznamami prihláseného používateľa, inak 404.
        Route::bind('library', fn (string $id) => Library::where('id_pouzivatel', Auth::id())->whereKey($id)->firstOrFail());
        Route::bind('book', fn (string $id) => Book::whereKey($id)
            ->whereHas('library', fn ($q) => $q->where('id_pouzivatel', Auth::id()))
            ->firstOrFail());
    }
}

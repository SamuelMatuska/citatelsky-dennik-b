<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\States\BookState;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// Zoznam na prečítanie (S.31): knihy v stave „na zozname“ zo všetkých knižníc prihláseného používateľa.
class ReadingListController extends Controller
{
    public function index(Request $request)
    {
        return BookResource::collection(
            Book::readingListOf($request->user()->id_pouzivatel)->with(['genre', 'library'])->get(),
        );
    }

    // Presun knihy na danú pozíciu, ostatné sa prečíslujú. Vlastníctvo knihy hlási route binding (cudzia = 404).
    public function move(Request $request, Book $book)
    {
        if ($book->id_stav !== BookState::TO_READ) {
            throw ValidationException::withMessages(['priority' => 'Kniha nie je v zozname na prečítanie.']);
        }

        $count = Book::readingListOf($request->user()->id_pouzivatel)->count();
        $data = $request->validate(
            ['priority' => ['required', 'integer', 'min:1', 'max:'.$count]],
            [
                'priority.required' => 'Zadajte novú pozíciu.',
                'priority.integer' => 'Pozícia musí byť celé číslo.',
                'priority.min' => "Pozícia musí byť od 1 do $count.",
                'priority.max' => "Pozícia musí byť od 1 do $count.",
            ],
        );
        $book->moveInReadingList($data['priority']);

        return new BookResource($book->fresh()->load(['genre', 'library']));
    }
}

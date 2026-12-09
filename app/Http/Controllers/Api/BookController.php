<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Library;
use App\States\BookState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Knihy v knižniciach prihláseného používateľa. Vlastníctvo hlása route binding (AppServiceProvider): cudzie = 404.
class BookController extends Controller
{
    public function index(Library $library)
    {
        return BookResource::collection(
            $library->books()->with('genre')->orderByDesc('id_kniha')->get(),
        );
    }

    public function store(Request $request, Library $library)
    {
        $data = $this->validated($request);
        $this->ensureBookLimit($library);
        $status = isset($data['status']) ? BookState::fromKey($data['status'])->id() : null;

        $book = DB::transaction(function () use ($library, $data, $status) {
            $book = Book::addTo($library, $this->columns($data), $status);
            // Zadané strany spustia automatické prechody; v „prečítanej“ sa ignorujú (entry akcia ich už vyplnila).
            if (isset($data['pages_read']) && $book->id_stav !== BookState::READ) {
                $book->recordPages($data['pages_read']);
            }

            return $book;
        });

        return response()->json(new BookResource($book->load('genre')), 201);
    }

    public function show(Book $book)
    {
        return new BookResource($book->load('genre'));
    }

    public function update(Request $request, Book $book)
    {
        $data = $this->validated($request, $book);

        // Strany sa v prečítanej knihe nezaznamenávajú; ak sa stav v tej istej požiadavke neopúšťa, je to chyba (SM.01).
        if (isset($data['pages_read']) && $book->id_stav === BookState::READ && ($data['status'] ?? 'read') === 'read') {
            $book->recordPages($data['pages_read']); // vyhodí 422
        }

        DB::transaction(function () use ($book, $data) {
            $book->fill($this->columns($data));
            $target = isset($data['status']) ? BookState::fromKey($data['status']) : null;
            // Strany nastaví zmena stavu iba pri skutočnom prechode do „neprečítaná“ (0) alebo „prečítaná“ (všetky).
            $resetsPages = $target && $target->id() !== $book->id_stav && in_array($target->id(), [BookState::UNREAD, BookState::READ], true);
            $pagesChanged = isset($data['pages']) && (int) $data['pages'] !== (int) $book->getOriginal('pocet_stran');

            if ($pagesChanged) {
                if ($book->pocet_stran < $book->precitane_strany && ! isset($data['pages_read']) && ! $resetsPages) {
                    // UC.08 – 6a; neplatí, ak sa v tej istej požiadavke strany zaznamenávajú alebo ich nastaví prechod do iného stavu.
                    throw ValidationException::withMessages(['pages' => "Počet strán nemôže byť menší ako počet prečítaných strán ({$book->precitane_strany})."]);
                }
                if ($book->id_stav === BookState::READ) {
                    $book->precitane_strany = $book->pocet_stran; // prečítaná kniha ostáva celá prečítaná (zväčšenie počtu strán)
                }
            }

            if ($target) {
                $book->changeState($target);
            }

            if (isset($data['pages_read']) && ! ($target && in_array($target->id(), [BookState::UNREAD, BookState::READ], true))) {
                // Zápis strán po prípadnej zmene stavu (napr. prečítaná → čítam a hneď n strán); strany určené stavom majú prednosť.
                $book->recordPages($data['pages_read']);
            } elseif ($pagesChanged && $book->id_stav !== BookState::READ && $book->precitane_strany > 0
                && $book->precitane_strany === $book->pocet_stran) {
                // UC.08 – 7a: nový počet strán sa rovná prečítaným stranám → automatický prechod do Prečítaná (S.39).
                $book->recordPages($book->precitane_strany);
            } else {
                $book->save();
            }

            // E.12: prečítané strany nikdy neprevýšia počet strán (zmena stavu ich nemusí vynulovať) – inak sa všetko vráti späť.
            if ($book->precitane_strany > $book->pocet_stran) {
                throw ValidationException::withMessages(['pages' => "Počet strán nemôže byť menší ako počet prečítaných strán ({$book->precitane_strany})."]);
            }
        });

        return new BookResource($book->load('genre'));
    }

    // Udalosť „zmeniť stav na X“.
    public function changeStatus(Request $request, Book $book)
    {
        $data = $request->validate(
            ['status' => ['required', Rule::in(BookState::keys())]],
            ['status.required' => 'Zadajte stav.', 'status.in' => 'Pole stav má neplatnú hodnotu.'],
        );
        $book->changeState(BookState::fromKey($data['status']));

        return new BookResource($book->load('genre'));
    }

    // Udalosť „zaznamenať strany(n)“.
    public function recordPages(Request $request, Book $book)
    {
        $data = $request->validate(
            ['pages_read' => ['required', 'integer', 'min:0']],
            ['pages_read.required' => 'Zadajte prečítané strany.', 'pages_read.integer' => 'Prečítané strany musia byť celé číslo.', 'pages_read.min' => 'Prečítané strany nemôžu byť záporné.'],
        );
        $book->recordPages($data['pages_read']);

        return new BookResource($book->load('genre'));
    }

    public function destroy(Book $book)
    {
        // Pred zmazaním sa vykoná exit akcia stavu (E.14, S.32): kniha zo zoznamu na prečítanie prečísluje priority ostatných.
        DB::transaction(function () use ($book) {
            $book->state()->exit($book);
            $book->delete(); // poznámky, pripomienky a položky zoznamov zmaže databáza (ON DELETE CASCADE)
        });

        return response()->noContent();
    }

    // E.08: používateľ má najviac config('diary.max_books') kníh cez všetky svoje knižnice.
    private function ensureBookLimit(Library $library): void
    {
        $count = Book::whereIn('id_kniznica', Library::where('id_pouzivatel', $library->id_pouzivatel)->select('id_kniznica'))->count();
        if ($count >= config('diary.max_books')) {
            throw ValidationException::withMessages(['books' => 'Dosiahli ste limit 10 000 kníh.']);
        }
    }

    // API názvy -> stĺpce tabuľky `kniha`.
    private function columns(array $data): array
    {
        $map = [
            'title' => 'nazov', 'author' => 'autor', 'publish_year' => 'rok_vydania', 'pages' => 'pocet_stran',
            'isbn' => 'isbn', 'target_date' => 'cielovy_datum',
        ];
        $columns = [];
        foreach ($map as $api => $column) {
            if (array_key_exists($api, $data)) {
                $columns[$column] = $data[$api];
            }
        }
        if (isset($data['genre'])) {
            $columns['id_zaner'] = Genre::where('nazov', $data['genre'])->value('id_zaner');
        }

        return $columns;
    }

    private function validated(Request $request, ?Book $book = null): array
    {
        if ($request->filled('isbn')) {
            $request->merge(['isbn' => strtoupper(preg_replace('/[\s-]/', '', (string) $request->input('isbn')))]);
        }
        $required = $book ? 'sometimes' : 'required';
        $pages = (int) $request->input('pages', $book?->pocet_stran);

        return $request->validate([
            'title' => [$required, 'string', 'max:255'],
            'author' => [$required, 'string', 'max:255'],
            'publish_year' => [$required, 'integer', 'min:0', 'max:'.now()->year],
            'genre' => [$required, 'string', Rule::exists('zaner', 'nazov')],
            'pages' => [$required, 'integer', 'min:1', 'max:100000'],
            'isbn' => ['nullable', 'regex:/^(\d{9}[\dX]|\d{13})$/'],
            'target_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
            'status' => ['sometimes', Rule::in(BookState::keys())],
            'pages_read' => ['sometimes', 'integer', 'min:0', 'max:'.max($pages, 0)],
        ], [
            'required' => 'Pole :attribute je povinné.',
            'string' => 'Pole :attribute musí byť text.',
            'integer' => 'Pole :attribute musí byť celé číslo.',
            'date' => 'Pole :attribute musí byť platný dátum.',
            'min' => 'Pole :attribute musí byť aspoň :min.',
            'max' => 'Pole :attribute môže byť najviac :max.',
            'in' => 'Pole :attribute má neplatnú hodnotu.',
            'target_date.after_or_equal' => 'Cieľový dátum nesmie byť skôr ako dnes.',
            'genre.exists' => 'Žáner musí byť z pevného zoznamu.',
            'isbn.regex' => 'ISBN musí mať 10 alebo 13 číslic.',
            'pages_read.max' => 'Prečítané strany nemôžu presiahnuť počet strán knihy.',
        ], [
            'title' => 'názov', 'author' => 'autor', 'publish_year' => 'rok vydania', 'genre' => 'žáner',
            'pages' => 'počet strán', 'isbn' => 'ISBN', 'status' => 'stav', 'pages_read' => 'prečítané strany',
            'target_date' => 'cieľový dátum',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Library;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->libraries()->withCount('books')->orderBy('id_kniznica')->get()
            ->map(fn (Library $l) => $this->present($l))->values();
    }

    public function store(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('kniznica', 'nazov')->where('id_pouzivatel', $request->user()->id_pouzivatel),
            ],
        ], [
            'name.required' => 'Zadajte názov knižnice.',
            'name.max' => 'Názov môže mať najviac 100 znakov.',
            'name.unique' => 'Knižnicu s týmto názvom už máte.',
        ]);

        $library = $request->user()->libraries()->create(['nazov' => $data['name']]);

        return response()->json($this->present($library->loadCount('books')), 201);
    }

    private function present(Library $library): array
    {
        return ['id' => $library->id_kniznica, 'name' => $library->nazov, 'books_count' => $library->books_count];
    }
}

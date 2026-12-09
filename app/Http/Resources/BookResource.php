<?php

namespace App\Http\Resources;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Book */
class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_kniha,
            'library_id' => $this->id_kniznica,
            'library' => $this->whenLoaded('library', fn () => $this->library->nazov),
            'title' => $this->nazov,
            'author' => $this->autor,
            'publish_year' => $this->rok_vydania,
            'genre' => $this->genre->nazov,
            'pages' => $this->pocet_stran,
            'isbn' => $this->isbn,
            'status' => $this->state()->key(),
            'pages_read' => $this->precitane_strany,
            'percent' => $this->percent(),
            'completed_at' => $this->datum_dokoncenia?->toDateString(),
            'target_date' => $this->cielovy_datum?->toDateString(),
            'priority' => $this->priorita,
        ];
    }
}

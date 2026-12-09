<?php

namespace App\Models;

use App\States\BookState;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Tabuľka `kniha`.
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected $table = 'kniha';

    protected $primaryKey = 'id_kniha';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'id_stav' => 'integer',
        'id_zaner' => 'integer',
        'rok_vydania' => 'integer',
        'pocet_stran' => 'integer',
        'precitane_strany' => 'integer',
        'priorita' => 'integer',
        'datum_dokoncenia' => 'date:Y-m-d',
        'cielovy_datum' => 'date:Y-m-d',
    ];

    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class, 'id_kniznica');
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class, 'id_zaner');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class, 'id_kniha');
    }

    /** Zoznam na prečítanie používateľa (S.31): knihy v stave „na zozname“ cez všetky jeho knižnice, podľa priority. */
    public static function readingListOf(int $userId): Builder
    {
        return static::query()
            ->whereIn('id_kniznica', Library::where('id_pouzivatel', $userId)->select('id_kniznica'))
            ->where('id_stav', BookState::TO_READ)
            ->orderBy('priorita')
            ->orderBy('id_kniha');
    }

    /** Presunie knihu v zozname na prečítanie na pozíciu $position (1..počet) a prečísluje ostatné. */
    public function moveInReadingList(int $position): void
    {
        DB::transaction(function () use ($position) {
            $userId = Library::whereKey($this->id_kniznica)->value('id_pouzivatel');
            $others = static::readingListOf($userId)->where('id_kniha', '!=', $this->id_kniha)->get()->all();
            array_splice($others, $position - 1, 0, [$this]);
            foreach ($others as $i => $book) {
                if ($book->priorita !== $i + 1) {
                    $book->priorita = $i + 1;
                    $book->save();
                }
            }
        });
    }

    public function percent(): int
    {
        return $this->pocet_stran > 0 ? intdiv($this->precitane_strany * 100, $this->pocet_stran) : 0;
    }

    public function state(): BookState
    {
        return BookState::for($this->id_stav);
    }

    /**
     * Udalosť „pridať knihu“ (choice pseudostav): bez zvoleného stavu vznikne neprečítaná,
     * inak kniha vznikne v zvolenom stave a vykoná sa jeho entry akcia.
     */
    public static function addTo(Library $library, array $attributes, ?int $stateId = null): self
    {
        $state = BookState::for($stateId ?? BookState::UNREAD);

        return DB::transaction(function () use ($library, $attributes, $state) {
            $book = new self($attributes);
            $book->id_kniznica = $library->id_kniznica;
            $book->id_stav = $state->id();
            $book->precitane_strany ??= 0;
            $state->entry($book);
            $book->save();

            return $book;
        });
    }

    /** Ručný prechod „zmeniť stav na X“. Zmena na rovnaký stav sa ignoruje. */
    public function changeState(int|BookState $target): void
    {
        $target = $target instanceof BookState ? $target : BookState::for($target);

        DB::transaction(function () use ($target) {
            $current = $this->state();
            if ($current->id() !== $target->id()) {
                $current->exit($this);
                $this->id_stav = $target->id();
                $target->entry($this);
            }
            $this->save();
        });
    }

    /** Udalosť „zaznamenať strany(n)“ s automatickými prechodmi (S.38, S.39); v stave Prečítaná je neplatná (422). */
    public function recordPages(int $pages): void
    {
        if ($this->id_stav === BookState::READ) {
            throw ValidationException::withMessages([
                'pages_read' => 'Kniha je prečítaná – na zaznamenanie strán zmeňte stav na Čítam.',
            ]);
        }

        if ($pages < 0 || $pages > $this->pocet_stran) {
            throw ValidationException::withMessages([
                'pages_read' => 'Prečítané strany musia byť od 0 do počtu strán knihy.',
            ]);
        }

        $this->precitane_strany = $pages;
        $target = $this->state()->afterPagesRecorded($this);

        $target ? $this->changeState($target) : $this->save();
    }
}

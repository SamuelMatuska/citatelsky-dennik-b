<?php

namespace App\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function percent(): int
    {
        return $this->pocet_stran > 0 ? intdiv($this->precitane_strany * 100, $this->pocet_stran) : 0;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Tabuľka `pripomienka` (SM.02). UI zatiaľ nie je, len model a služba (App\Services\ReminderService).
class Reminder extends Model
{
    public const PLANNED = 1;      // naplánovaná

    public const SEND_ERROR = 2;   // chyba odoslania

    protected $table = 'pripomienka';

    protected $primaryKey = 'id_pripomienka';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['cas_pripomienky' => 'datetime'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'id_kniha');
    }
}

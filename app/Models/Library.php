<?php

namespace App\Models;

use Database\Factories\LibraryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Tabuľka `kniznica`.
class Library extends Model
{
    /** @use HasFactory<LibraryFactory> */
    use HasFactory;

    protected $table = 'kniznica';

    protected $primaryKey = 'id_kniznica';

    public $timestamps = false;

    protected $fillable = ['id_pouzivatel', 'nazov'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pouzivatel');
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'id_kniznica');
    }
}

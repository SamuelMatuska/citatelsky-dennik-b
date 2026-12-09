<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

// Tabuľka `pouzivatel`: id_pouzivatel, email, heslo_hash. Bez časových pečiatok a bez „remember me“.
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $table = 'pouzivatel';

    protected $primaryKey = 'id_pouzivatel';

    public $timestamps = false;

    protected $fillable = ['email', 'heslo_hash'];

    protected $hidden = ['heslo_hash'];

    protected function casts(): array
    {
        return ['heslo_hash' => 'hashed'];
    }

    public function getAuthPasswordName(): string
    {
        return 'heslo_hash';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function libraries(): HasMany
    {
        return $this->hasMany(Library::class, 'id_pouzivatel');
    }
}

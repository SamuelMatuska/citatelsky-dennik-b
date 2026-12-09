<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Číselník `zaner`.
class Genre extends Model
{
    protected $table = 'zaner';

    protected $primaryKey = 'id_zaner';

    public $incrementing = false;

    public $timestamps = false;
}

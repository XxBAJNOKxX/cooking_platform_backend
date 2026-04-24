<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Mértékegység (pl. „ek”, „g”) katalógus-modell.
 */
class Unit extends Model
{
    protected $fillable = ['name'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Recept-kategória (pl. „Desszert”, „Leves”) — many-to-many a receptekkel.
 */
class Category extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
    ];

    public function recipes()
    {
        return $this->belongsToMany(Recipe::class);
    }
}

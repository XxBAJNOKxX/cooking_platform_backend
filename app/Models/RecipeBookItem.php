<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Receptkönyv-tétel — pivot tábla a könyv és a recept között, sorrenddel és opcionális megjegyzéssel.
 */
class RecipeBookItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'recipe_book_id',
        'recipe_id',
        'position',
        'note',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function book()
    {
        return $this->belongsTo(RecipeBook::class, 'recipe_book_id');
    }

    public function recipe()
    {
        return $this->belongsTo(Recipe::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kedvenc recept kapcsolótábla (user ↔ recipe).
 */
class Favorite extends Model
{
    protected $fillable = ['user_id', 'recipe_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function recipe()
    {
        return $this->belongsTo(Recipe::class);
    }
}

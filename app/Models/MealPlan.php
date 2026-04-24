<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Tervezett étkezés — felhasználó × recept × dátum × típus.
 */
class MealPlan extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'recipe_id',
        'planned_date',
        'meal_type',
        'servings',
    ];

    protected $casts = [
        'planned_date' => 'date',
        'servings'     => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function recipe()
    {
        return $this->belongsTo(Recipe::class);
    }
}

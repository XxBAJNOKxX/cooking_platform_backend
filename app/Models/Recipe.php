<?php

namespace App\Models;

use App\Observers\RecipeObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(RecipeObserver::class)]
/**
 * Recept — kategóriák, hozzávalók (pivot: mennyiség/egység/csoport), értékelések, kedvencek.
 */
class Recipe extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'steps',
        'prep_time',
        'servings',
        'difficulty',
        'image_url',
    ];

    protected $casts = [
        'prep_time' => 'integer',
        'servings'  => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function ingredients()
    {
        return $this->belongsToMany(Ingredient::class)
            ->withPivot('quantity', 'unit', 'group_name', 'position')
            ->withCasts([
                'quantity' => 'decimal:2',
                'position' => 'integer',
            ])
            ->withTimestamps()
            ->orderByPivot('position');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function mealPlans()
    {
        return $this->hasMany(MealPlan::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }
}

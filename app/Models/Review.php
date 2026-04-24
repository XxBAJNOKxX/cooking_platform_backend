<?php

namespace App\Models;

use App\Observers\ReviewObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(ReviewObserver::class)]
/**
 * Recept-értékelés (1–5 csillag + opcionális komment és fotó).
 */
class Review extends Model
{
    use HasFactory;
    protected $fillable = [
        'recipe_id',
        'user_id',
        'rating',
        'comment',
        'photo_url',
    ];

    protected $casts = [
        'rating' => 'integer',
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

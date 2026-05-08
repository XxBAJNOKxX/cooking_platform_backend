<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Receptkönyv — felhasználó által létrehozott, sorrendezhető és nyomtatható receptgyűjtemény.
 */
class RecipeBook extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'subtitle',
        'description',
        'cover_image_url',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(RecipeBookItem::class)->orderBy('position');
    }

    public function recipes()
    {
        return $this->belongsToMany(Recipe::class, 'recipe_book_items')
            ->withPivot('position', 'note')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    /**
     * Filter recipe books for the given user, unless the user is an admin.
     * Helps prevent ID enumeration (Information Disclosure) by returning 404 instead of 403.
     */
    public function scopeForUser($query, ?User $user)
    {
        if ($user && (bool) ($user->getAttributes()['is_admin'] ?? false)) {
            return $query;
        }

        return $query->where('user_id', $user?->id);
    }
}

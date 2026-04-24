<?php

namespace App\Models;

use App\Observers\KitchenToolObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(KitchenToolObserver::class)]
/**
 * Kölcsönözhető konyhai eszköz (cím, ár, GPS, tulajdonos).
 */
class KitchenTool extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'image_url',
        'price_per_day',
        'address',
        'country',
        'county',
        'city',
        'postal_code',
        'street',
        'house_number',
        'latitude',
        'longitude',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'price_per_day' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'tool_id');
    }
}

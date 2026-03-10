<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KitchenTool extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
        'image_url',
        'price_per_day',
        'address',
        'latitude',
        'longitude',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

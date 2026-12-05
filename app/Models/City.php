<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    protected $casts = [
        'is_featured' => 'boolean',
    ];

    public function guides(): HasMany
    {
        return $this->hasMany(GuideData::class, 'city_id');
    }

    public function venuesEvents(): HasMany
    {
        return $this->hasMany(VenueEvent::class);
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class);
    }
}

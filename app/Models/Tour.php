<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tour extends Model
{
    protected $casts = [
        'price_per_hour' => 'decimal:2',
    ];

    public function guide(): BelongsTo
    {
        return $this->belongsTo(GuideData::class, 'guide_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function venueEvent(): BelongsTo
    {
        return $this->belongsTo(VenueEvent::class, 'venue_event_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuideData extends Model
{
    protected $table = 'guide_data';

    protected $casts = [
        'verified' => 'boolean',
        'verified_by_admin' => 'boolean',
        'is_active' => 'boolean',
        'price_per_hour' => 'decimal:2',
        'rating_avg' => 'decimal:2',
        'review_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'guide_languages', 'guide_id', 'language_id')
            ->withTimestamps();
    }

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class, 'guide_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'guide_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Language extends Model
{
    public function guides(): BelongsToMany
    {
        return $this->belongsToMany(GuideData::class, 'guide_languages', 'language_id', 'guide_id')
            ->withTimestamps();
    }
}

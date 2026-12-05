<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentBlock extends Model
{
    protected $casts = [
        'is_active' => 'boolean',
    ];
}

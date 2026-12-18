<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shortlist extends Model
{
    protected $fillable = [
        'code', 'slugs',
    ];

    protected function casts(): array
    {
        return ['slugs' => 'array'];
    }
}

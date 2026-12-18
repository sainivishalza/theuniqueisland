<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IslandSeasonalPrice extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'island_id', 'label', 'date_from', 'date_to', 'price_night',
    ];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date', 'price_night' => 'decimal:2'];
    }
}

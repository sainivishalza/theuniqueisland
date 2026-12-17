<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IslandSeasonalPrice extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date', 'price_night' => 'decimal:2'];
    }
}

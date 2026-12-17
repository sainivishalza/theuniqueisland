<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IslandAvailability extends Model
{
    protected $table = 'island_availability';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date'];
    }
}

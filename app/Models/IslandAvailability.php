<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IslandAvailability extends Model
{
    protected $table = 'island_availability';

    protected $fillable = [
        'island_id', 'date_from', 'date_to', 'status', 'feed_id',
    ];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date'];
    }
}

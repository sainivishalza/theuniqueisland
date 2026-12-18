<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IslandPriceChange extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'island_id', 'old_price', 'new_price', 'currency',
    ];

    protected function casts(): array
    {
        return ['old_price' => 'decimal:2', 'new_price' => 'decimal:2', 'created_at' => 'datetime'];
    }
}

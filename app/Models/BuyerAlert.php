<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuyerAlert extends Model
{
    protected $fillable = ['name', 'email', 'country_code', 'listing', 'max_price', 'currency', 'min_ha', 'send_to_buyer', 'active', 'checked_at'];

    protected function casts(): array
    {
        return ['max_price' => 'decimal:2', 'min_ha' => 'decimal:2', 'send_to_buyer' => 'boolean', 'active' => 'boolean', 'checked_at' => 'datetime'];
    }
}

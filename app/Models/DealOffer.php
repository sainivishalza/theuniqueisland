<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DealOffer extends Model
{
    protected $fillable = ['deal_id', 'by', 'amount', 'currency', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}

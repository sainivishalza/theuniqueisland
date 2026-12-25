<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchTerm extends Model
{
    protected $fillable = ['kind', 'term', 'clicks', 'impressions', 'position', 'idea'];

    protected function casts(): array
    {
        return ['clicks' => 'integer', 'impressions' => 'integer', 'position' => 'decimal:1'];
    }
}

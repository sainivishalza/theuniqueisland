<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $guarded = [];

    public function islands()
    {
        return $this->hasMany(Island::class, 'country_code', 'code');
    }
}

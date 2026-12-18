<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A fraud pattern our team has confirmed, shown on the public "scam alerts" page so buyers can recognise it. Written by admins. */
class ScamAlert extends Model
{
    protected $fillable = [
        'title', 'body', 'is_published',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}

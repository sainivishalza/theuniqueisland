<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Testimonial extends Model
{
    use LogsActivity;

    protected $fillable = [
        'author', 'role', 'quote', 'rating', 'is_demo',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['author', 'rating'])->logOnlyDirty();
    }
}

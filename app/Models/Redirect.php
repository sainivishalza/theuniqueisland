<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Redirect extends Model
{
    use LogsActivity;

    protected $fillable = [
        'from_path', 'to_url', 'status_code',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['from_path', 'to_url'])->logOnlyDirty();
    }
}

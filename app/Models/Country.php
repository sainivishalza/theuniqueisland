<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Country extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code', 'name', 'flag', 'currency', 'island_count',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'currency'])->logOnlyDirty();
    }

    public function islands(): HasMany
    {
        return $this->hasMany(Island::class, 'country_code', 'code');
    }
}

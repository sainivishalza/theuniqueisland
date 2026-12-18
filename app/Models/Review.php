<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Review extends Model
{
    use LogsActivity;

    protected $fillable = [
        'island_id', 'user_id', 'rating', 'body', 'status',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'rating'])->logOnlyDirty();
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

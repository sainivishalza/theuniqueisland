<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedSearch extends Model
{
    protected $fillable = [
        'user_id', 'name', 'filters', 'email_alerts', 'last_alerted_at', 'alert_frequency',
    ];

    protected function casts(): array
    {
        return ['filters' => 'array', 'email_alerts' => 'boolean', 'last_alerted_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A signed-in buyer started writing to the seller of an island. Used for one reminder when the message was never sent. */
class EnquiryStart extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'island_id', 'started_at', 'reminded_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }
}

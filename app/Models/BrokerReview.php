<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A buyer's review of the broker or owner after a closed deal. Shown on the host's page only once the owner approved it. */
class BrokerReview extends Model
{
    protected $fillable = ['host_id', 'deal_id', 'name', 'rating', 'body', 'status'];

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}

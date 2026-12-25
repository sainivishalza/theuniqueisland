<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone asked our team to phone them. One booked from an island page is a viewing: a video call or a planned visit, tied to the island and, when the buyer already has one, to their deal. */
class CallbackRequest extends Model
{
    public const TOPICS = ['buying' => 'Buying an island', 'renting' => 'Renting an island', 'listing' => 'Listing my island', 'consultation' => 'A 20-minute consultation', 'walkthrough' => 'A live video walkthrough', 'trip' => 'Planning an inspection visit', 'other' => 'Something else'];

    protected $fillable = [
        'name', 'email', 'phone', 'topic', 'preferred_time', 'message', 'slot',
        'status', 'island_id', 'deal_id', 'visit_on',
    ];

    protected function casts(): array
    {
        return ['visit_on' => 'date'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}

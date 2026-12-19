<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enquiry extends Model
{
    use HasFactory;

    /** Extras a renter can ask the host about. */
    public const NEEDS = ['transfer' => 'boat or air transfer', 'food' => 'food and drink provisioning', 'chef' => 'a chef', 'dive' => 'diving or fishing'];

    protected $fillable = [
        'ref',
        'review_invited_at', 'follow_up_consent', 'follow_up_sent_at', 'post_stay_sent_at',
        'island_id', 'user_id', 'type', 'name', 'email', 'phone',
        'message', 'check_in', 'check_out', 'guests', 'status', 'offer_amount',
        'offer_currency', 'chased_at', 'escalated_at',
    ];

    /** What a host may see: not a report about their listing, not a message the scam screen is holding. */
    public function scopeVisibleToHost(Builder $query): Builder
    {
        return $query->where('type', '!=', 'report')->where('status', '!=', 'flagged');
    }

    public function deal(): HasOne
    {
        return $this->hasOne(Deal::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(EnquiryReply::class)->oldest();
    }

    protected function casts(): array
    {
        return ['check_in' => 'date', 'check_out' => 'date', 'offer_amount' => 'decimal:2'];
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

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
    /** Optional answers on the buy and offer forms. Nothing here is checked: it is what the buyer chose to say. */
    public const BUDGETS = ['under-250k' => 'Under USD 250,000', '250k-1m' => 'USD 250,000 to 1 million', '1m-5m' => 'USD 1 to 5 million', '5m-plus' => 'Over USD 5 million'];

    public const FUNDING = ['cash' => 'Cash, funds ready', 'financing' => 'With a loan or financing', 'unsure' => 'Not decided yet'];

    public const NEEDS = ['transfer' => 'boat or air transfer', 'food' => 'food and drink provisioning', 'chef' => 'a chef', 'dive' => 'diving or fishing'];

    protected $fillable = [
        'ref',
        'review_invited_at', 'follow_up_consent', 'follow_up_series', 'follow_up_sent_at', 'follow_up_early_at', 'follow_up_late_at', 'post_stay_sent_at',
        'island_id', 'user_id', 'type', 'name', 'email', 'phone',
        'message', 'check_in', 'check_out', 'guests', 'status', 'offer_amount',
        'offer_currency', 'chased_at', 'escalated_at', 'budget_band', 'buyer_timeline', 'funding',
        'utm_source', 'utm_medium', 'utm_campaign', 'referrer_host', 'voice_note', 'headline_variant',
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

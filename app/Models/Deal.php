<?php

namespace App\Models;

use App\Actions\Alerts\HotBuyerAlert;
use App\Actions\Deals\SendDealUpdate;
use App\Actions\Deals\SendIntroductionSlip;
use App\Settings\PanelSettings;
use App\Support\Agent\AgentLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** One buyer we are taking towards a sale or rental, and the commission we expect. A record only: no money moves on this site. */
class Deal extends Model
{
    use LogsActivity;

    public const STAGES = ['lead' => 'Lead', 'viewing' => 'Viewing', 'offer' => 'Offer', 'contract' => 'Contract', 'closed' => 'Closed', 'lost' => 'Lost'];

    protected $fillable = ['island_id', 'host_id', 'enquiry_id', 'buyer_name', 'buyer_email', 'stage', 'currency', 'sale_value', 'commission_percent', 'paid_on', 'notes', 'checklist', 'agent_paused_at', 'buyer_score', 'buyer_signals', 'scored_at', 'provider_id', 'buyer_citizenship', 'buying_as', 'buyer_timeline', 'meeting_requested_at', 'viewing_requested_at', 'viewing_options', 'viewing_mode', 'co_host_id', 'co_host_share'];

    /** Stages in order: the agent only ever moves a deal forward, never back. */
    public static function stageRank(string $stage): int
    {
        return array_search($stage, ['lead', 'viewing', 'offer', 'contract', 'closed'], true) === false ? 99 : (int) array_search($stage, ['lead', 'viewing', 'offer', 'contract', 'closed'], true);
    }

    /** Moves the deal to a later stage, never back, and notes why in the agent's log. */
    public function moveForwardTo(string $stage, string $why): bool
    {
        if ($this->stage === 'lost' || self::stageRank($stage) <= self::stageRank($this->stage)) {
            return false;
        }
        $from = $this->stage;
        $this->update(['stage' => $stage]);
        AgentLog::record('stage_moved', $this, ['from' => $from, 'to' => $stage, 'why' => $why]);
        app(HotBuyerAlert::class)->deal($this);
        $this->remindAgreement();

        return true;
    }

    /** True when the broker on this deal has not accepted the commission agreement yet, so the commission is not agreed in writing. */
    public function needsAgreement(): bool
    {
        $host = $this->host;

        return $host !== null && $host->is_broker && $host->agreement_accepted_at === null;
    }

    /** Once a deal reaches the offer stage, a task for today if the broker has not accepted the commission agreement. Made only once per deal. */
    public function remindAgreement(): void
    {
        if (! in_array($this->stage, ['offer', 'contract'], true) || ! $this->needsAgreement()) {
            return;
        }
        $title = 'Get the commission agreement accepted by '.$this->host->display_name.' before deal #'.$this->id.' goes further';
        Task::firstOrCreate(['deal_id' => $this->id, 'title' => $title], ['due_on' => today(), 'host_id' => $this->host_id]);
    }

    public const BUYING_AS = ['person' => 'In my own name', 'company' => 'Through a company', 'unsure' => 'Not sure yet'];

    public const TIMELINES = ['3m' => 'Within 3 months', '6m' => 'Within 6 months', '12m' => 'Within a year', 'later' => 'Later or not sure'];

    public const CHECKLIST = ['id' => 'Passport or ID ready', 'funds' => 'Proof of funds ready', 'lawyer' => 'Independent local lawyer appointed', 'permit' => 'Checked whether a foreign buyer permit is needed', 'visit' => 'Island visited or live walkthrough done', 'title' => 'Title and boundaries checked by your lawyer'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['stage', 'sale_value', 'commission_percent', 'paid_on'])->logOnlyDirty();
    }

    protected static function booted(): void
    {
        // The buyer hears when their purchase moves forward, if deal update emails are on.
        static::updated(function (Deal $deal) {
            if ($deal->wasChanged('stage')) {
                rescue(fn () => app(SendDealUpdate::class)($deal));
            }
        });

        static::created(function (Deal $deal) {
            if (rescue(fn () => app(PanelSettings::class)->intro_slip_auto, false, false)) {
                rescue(fn () => app(SendIntroductionSlip::class)($deal));
            }
        });

        // Worked out in whole cents and hundredths of a percent, so the rounding is exact.
        static::saving(function (Deal $deal) {
            $deal->commission_amount = $deal->sale_value === null || $deal->commission_percent === null ? null
                : number_format(intdiv((int) round($deal->sale_value * 100) * (int) round($deal->commission_percent * 100) + 5000, 10000) / 100, 2, '.', '');
        });
    }

    protected function casts(): array
    {
        return ['sale_value' => 'decimal:2', 'commission_percent' => 'decimal:2', 'commission_amount' => 'decimal:2', 'paid_on' => 'date', 'introduced_at' => 'datetime', 'broker_answered_at' => 'datetime', 'buyer_answered_at' => 'datetime', 'checklist' => 'array', 'agent_paused_at' => 'datetime', 'buyer_signals' => 'array', 'scored_at' => 'datetime', 'meeting_requested_at' => 'datetime', 'viewing_requested_at' => 'datetime', 'viewing_options' => 'array', 'review_asked_at' => 'datetime', 'co_host_share' => 'decimal:2', 'survey_sent_at' => 'datetime'];
    }

    public function coHost(): BelongsTo
    {
        return $this->belongsTo(Host::class, 'co_host_id');
    }

    /**
     * When a second broker shares the commission: their part and what is left. Null without a second broker or a commission.
     *
     * @return array{second: float, rest: float}|null
     */
    public function commissionSplit(): ?array
    {
        if (! $this->co_host_id || $this->co_host_share === null || $this->commission_amount === null) {
            return null;
        }
        $second = round((float) $this->commission_amount * (float) $this->co_host_share / 100, 2);

        return ['second' => $second, 'rest' => round((float) $this->commission_amount - $second, 2)];
    }

    public function offers(): HasMany
    {
        return $this->hasMany(DealOffer::class)->latest()->latest('id');
    }

    /** The partner firm (lawyer, company formation, visas) the owner put on this deal. */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DealMessage::class)->oldest('id');
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    /** Starts a deal from an enquiry, filling in what is already known. Asking twice gives the same deal. */
    public static function fromEnquiry(Enquiry $enquiry): self
    {
        $island = $enquiry->island;
        $offer = $enquiry->offer_amount;
        $sale = $enquiry->type !== 'rent';

        return self::firstOrCreate(['enquiry_id' => $enquiry->id], [
            'island_id' => $island?->id,
            'host_id' => $island?->host_id,
            'buyer_name' => $enquiry->name,
            'buyer_email' => $enquiry->email,
            'currency' => ($offer ? $enquiry->offer_currency : $island?->sale_currency) ?: 'USD',
            'sale_value' => $offer ?: ($sale ? $island?->sale_price : null),
            'commission_percent' => $island?->host?->commission_percent,
        ]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A buyer's answer to "what stopped you buying?", sent once after a lost deal or a quiet enquiry. */
class SurveyAnswer extends Model
{
    public const REASONS = ['price' => 'The price', 'found_other' => 'I found another island', 'access' => 'Access, water or power', 'title' => 'Ownership or legal worries',
        'timing' => 'The timing is not right', 'financing' => 'Financing', 'no_answer' => 'I did not get answers', 'other' => 'Something else'];

    protected $fillable = ['deal_id', 'enquiry_id', 'reason', 'note'];

    /** @return BelongsTo<Deal, $this> */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One step of checking that a seller owns an island. It keeps results only, never an ID number or an ID photo. */
class OwnershipCheck extends Model
{
    public const KINDS = ['id' => 'Seller ID check', 'registry' => 'Land registry', 'first_pass' => 'Agent\'s first checks', 'lawyer' => 'Partner lawyer confirmation'];

    public const STATUSES = ['pending' => 'Waiting', 'passed' => 'Passed', 'needs_review' => 'Needs your review', 'failed' => 'Failed'];

    protected $fillable = ['island_id', 'host_id', 'kind', 'status', 'provider', 'reference', 'details', 'provider_id', 'checked_by', 'checked_at', 'notes'];

    protected function casts(): array
    {
        return ['details' => 'array', 'checked_at' => 'datetime'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function lawyer(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }
}

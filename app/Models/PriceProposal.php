<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A new asking price a broker sent from their private page. The listing changes only when staff approve it. */
class PriceProposal extends Model
{
    protected $fillable = ['island_id', 'host_id', 'old_price', 'new_price', 'currency', 'status'];

    protected function casts(): array
    {
        return ['old_price' => 'decimal:2', 'new_price' => 'decimal:2'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function approve(): void
    {
        $this->island->update(['sale_price' => $this->new_price]);
        $this->update(['status' => 'approved']);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A translated listing description waiting for the owner to read it. */
class ListingTranslation extends Model
{
    protected $fillable = ['island_id', 'locale', 'text', 'status'];

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    /** Puts the text on the listing. */
    public function approve(): void
    {
        $this->island->setTranslation('description', $this->locale, $this->text)->save();
        $this->update(['status' => 'approved']);
    }
}
